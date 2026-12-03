<?php

// Real public GitHub transport; no pre_http_request mock or local replacement download.
require_once ABSPATH . 'wp-admin/includes/admin.php';
require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

function cc_live_assert(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

cc_live_assert(defined('WP_CLI') && WP_CLI && getenv('CHAPCLICK_LIVE_DISPOSABLE') === '1', 'Expected disposable CLI environment.');
$action = getenv('CHAPCLICK_LIVE_ACTION');
$target = (string) getenv('CHAPCLICK_LIVE_TARGET_VERSION');
$targetCommit = (string) getenv('CHAPCLICK_LIVE_TARGET_COMMIT');
$targetZip = (string) getenv('CHAPCLICK_LIVE_PAIR') . '/target/chapclick-framework-' . $target . '.zip';
$plugin = 'chapclick-framework/chapclick-framework.php';
$repository = 'yekta-kalantary/chapclick-framework';
$api = 'https://api.github.com/repos/' . $repository . '/releases';
$package = 'https://github.com/' . $repository . '/releases/download/v' . $target . '/chapclick-framework-' . $target . '.zip';
$metadata = 'https://github.com/' . $repository . '/releases/download/v' . $target . '/update.json';
cc_live_assert(preg_match('/\A0\.2\.0-alpha\.[1-9][0-9]{0,5}\z/', $target) === 1, 'Invalid target version.');
cc_live_assert(preg_match('/\A[a-f0-9]{40}\z/', $targetCommit) === 1 && is_file($targetZip), 'Expected independently verified target package.');
$targetHash = hash_file('sha256', $targetZip);
cc_live_assert(is_string($targetHash), 'Cannot hash verified target.');
$assertApprovedMetadata = static function () use ($target, $targetCommit, $targetHash): void {
    // The updater must have resolved the actual API and metadata, not merely received a redirect.
    $resolved = \Chapclick\Update\ReleaseClient::resolve(get_site_transient('chapclick_release_v1_preview'), true);
    cc_live_assert($resolved !== null && $resolved->version === $target && $resolved->commit === $targetCommit
        && hash_equals($targetHash, $resolved->sha256), 'Live updater metadata does not match the independently verified target.');
};
cc_live_assert(current_user_can('update_plugins'), 'Expected disposable administrator.');
cc_live_assert(is_multisite() ? is_plugin_active_for_network($plugin) : is_plugin_active($plugin), 'Plugin inactive.');
cc_live_assert(in_array($action, ['stable', 'preview', 'current', 'cli', 'bulk', 'cron-off', 'cron-on'], true), 'Invalid action.');

$events = ['api' => 0, 'metadata' => 0, 'package' => 0, 'asset' => 0];
add_action('http_api_debug', static function ($response, $context, $class, $args, $url) use (&$events, $api, $package, $metadata) {
    if ($context !== 'response' || is_wp_error($response)) {
        return;
    }
    $status = (int) wp_remote_retrieve_response_code($response);
    if ($url === $api . '/latest' || $url === $api . '?per_page=20') {
        if (in_array($status, [200, 404], true)) {
            ++$events['api'];
        }
    } elseif ($url === $metadata && in_array($status, [200, 301, 302, 303, 307, 308], true)) {
        ++$events['metadata'];
    } elseif ($url === $package && in_array($status, [200, 301, 302, 303, 307, 308], true)) {
        ++$events['package'];
        if ($status === 200) {
            ++$events['asset'];
        }
    } elseif ($status === 200 && in_array(wp_parse_url($url, PHP_URL_HOST), ['release-assets.githubusercontent.com', 'objects.githubusercontent.com'], true)) {
        ++$events['asset'];
    }
}, 10, 5);

if ($action !== 'stable') {
    cc_live_assert(! defined('CHAPCLICK_UPDATE_PRERELEASE'), 'Preview must be explicitly opted in by this test process.');
    define('CHAPCLICK_UPDATE_PRERELEASE', true);
}
foreach (['chapclick_release_v1_stable', 'chapclick_release_v1_preview', 'update_plugins'] as $transient) {
    delete_site_transient($transient);
}
if (! defined('FS_METHOD')) {
    define('FS_METHOD', 'direct');
}

if (in_array($action, ['cron-off', 'cron-on'], true)) {
    cc_live_assert(! is_multisite() && home_url('/') === 'http://127.0.0.1:8082/', 'Expected local single-site loopback.');
    add_filter('auto_update_core', '__return_false', PHP_INT_MAX);
    add_filter('auto_update_theme', '__return_false', PHP_INT_MAX);
    add_filter('auto_update_translation', '__return_false', PHP_INT_MAX);
    add_filter('auto_update_plugin', static fn ($value, $item) => ($item->plugin ?? null) === $plugin ? $value : false, PHP_INT_MAX, 2);
    add_filter('pre_wp_mail', '__return_true');
    foreach (['update_core', 'update_themes'] as $transient) {
        delete_site_transient($transient);
    }
    $previous = get_site_option('auto_update_plugins', []);
    $enabled = $action === 'cron-on';
    update_site_option('auto_update_plugins', $enabled ? [$plugin] : []);
    $attempts = $cronRan = 0;
    add_action('wp_maybe_auto_update', static function () use (&$cronRan) { ++$cronRan; }, 1);
    add_action('pre_auto_update', static function ($type, $item) use (&$attempts, $plugin, $target, $assertApprovedMetadata) {
        cc_live_assert($type === 'plugin' && ($item->plugin ?? null) === $plugin && ($item->new_version ?? null) === $target, 'Unexpected automatic upgrade.');
        $assertApprovedMetadata();
        ++$attempts;
    }, 10, 2);
    add_action('shutdown', static function () use ($previous, $enabled, &$attempts, &$cronRan, &$events, $assertApprovedMetadata) {
        update_site_option('auto_update_plugins', $previous);
        cc_live_assert($cronRan > 0 && $events['api'] > 0 && $events['metadata'] > 0, 'Scheduled updater or real discovery did not run.');
        cc_live_assert($enabled ? $attempts === 1 && $events['package'] > 0 && $events['asset'] > 0
            : $attempts === 0 && $events['package'] === 0, 'Scheduled automatic update did not honor policy.');
        $assertApprovedMetadata();
        echo "Real scheduled GitHub update policy verified.\n";
    });
    return;
}

wp_update_plugins();
$updates = get_site_transient('update_plugins');
$offer = $updates->response[$plugin] ?? null;
cc_live_assert($events['api'] > 0, 'No successful real GitHub discovery request.');
if ($action !== 'stable') {
    $assertApprovedMetadata();
}
if (in_array($action, ['stable', 'current'], true)) {
    cc_live_assert($offer === null, 'Unexpected update; selected pair is not current or a newer stable release exists.');
    if ($action === 'current') {
        cc_live_assert($events['metadata'] > 0, 'Current-version check did not retrieve actual release metadata.');
    }
    echo "Real GitHub no-update behavior verified ($action).\n";
    return;
}
cc_live_assert(is_object($offer) && ($offer->new_version ?? null) === $target && ($offer->package ?? null) === $package,
    'Actual updater did not select the approved target; stop rather than override discovery.');
cc_live_assert($events['metadata'] > 0, 'No real update metadata request.');
if ($action === 'preview') {
    echo "Real preview discovery verified for $target.\n";
    return;
}
if ($action === 'cli') {
    add_action('shutdown', static function () use (&$events) {
        cc_live_assert($events['package'] > 0 && $events['asset'] > 0, 'WP-CLI did not fetch the real GitHub release asset.');
    });
    return;
}
$skin = new Automatic_Upgrader_Skin();
$upgrader = new Plugin_Upgrader($skin);
$result = $upgrader->bulk_upgrade([$plugin]);
cc_live_assert(is_array($result) && is_array($result[$plugin] ?? null), 'Native core replacement failed.');
cc_live_assert($events['package'] > 0 && $events['asset'] > 0, 'Native core did not fetch the real GitHub release asset.');
echo "Real native core GitHub package replacement completed.\n";
