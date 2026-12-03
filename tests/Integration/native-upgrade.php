<?php

// Disposable CI only. GitHub transport is simulated, but both ZIPs are actual locked source builds.
// The WordPress discovery, update transient, Plugin_Upgrader and filesystem replacement are real.
use Chapclick\Update\ReleaseMetadata;

require_once ABSPATH . 'wp-admin/includes/admin.php';
require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

function cc_native_assert(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

function cc_native_state(): array
{
    $state = [];
    $current = get_current_blog_id();
    $sites = is_multisite() ? get_sites(['fields' => 'ids', 'number' => 0]) : [$current];
    foreach ($sites as $site) {
        $switched = (int) $site !== $current;
        if ($switched) {
            switch_to_blog((int) $site);
        }
        try {
            foreach (['chapclick-demo-plugin', 'chapclick-demo-addon', 'migration-fixture'] as $module) {
                $key = 'chapclick_s_' . hash('sha256', $module . ':settings');
                $state[(int) $site][$module] = get_option($key, null);
            }
            $state[(int) $site]['active_plugins'] = get_option('active_plugins', []);
        } finally {
            if ($switched) {
                restore_current_blog();
            }
        }
    }
    ksort($state);
    return ['sites' => $state, 'network_active' => is_multisite() ? get_site_option('active_sitewide_plugins', []) : []];
}

function cc_native_verify_zip(string $path): void
{
    $zip = new ZipArchive();
    cc_native_assert($zip->open($path, ZipArchive::RDONLY) === true, 'Expected package unavailable.');
    $expected = [];
    $root = WP_PLUGIN_DIR . '/chapclick-framework/';
    try {
        for ($i = 0; $i < $zip->numFiles; ++$i) {
            $name = $zip->getNameIndex($i);
            $bytes = $zip->getFromIndex($i);
            cc_native_assert(is_string($name) && str_starts_with($name, 'chapclick-framework/') && is_string($bytes), 'Invalid reference member.');
            $relative = substr($name, strlen('chapclick-framework/'));
            $expected[$relative] = hash('sha256', $bytes);
        }
    } finally {
        $zip->close();
    }
    $actual = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        cc_native_assert($file->isFile() && ! $file->isLink(), 'Unexpected installed member.');
        $actual[substr($file->getPathname(), strlen($root))] = hash_file('sha256', $file->getPathname());
    }
    ksort($expected);
    ksort($actual);
    cc_native_assert($actual === $expected, 'Installed files differ from exact reference ZIP.');
}

$plugin = 'chapclick-framework/chapclick-framework.php';
cc_native_assert(current_user_can('update_plugins'), 'Expected disposable administrator.');
cc_native_assert(is_multisite() ? is_plugin_active_for_network($plugin) : is_plugin_active($plugin), 'Framework is not active.');
$action = getenv('CHAPCLICK_NATIVE_ACTION');
if (in_array($action, ['snapshot', 'verify'], true)) {
    cc_native_verify_zip((string) getenv('CHAPCLICK_NATIVE_EXPECT_ZIP'));
    $state = cc_native_state();
    $snapshot = (string) getenv('CHAPCLICK_NATIVE_STATE');
    $runtime = $GLOBALS['chapclick_reader_runtime'] ?? null;
    cc_native_assert($runtime instanceof \Chapclick\Contracts\SettingsRuntime, 'Reader runtime not registered.');
    $document = $state['sites'][get_current_blog_id()]['chapclick-demo-plugin'];
    cc_native_assert(is_string($document['values']['site_name'] ?? null), 'Seeded settings are missing.');
    cc_native_assert($runtime->settings('chapclick-demo-plugin', 'settings')->getString('site_name') === $document['values']['site_name'], 'Consumer reader mismatch.');
    $request = new WP_REST_Request('GET', '/chapclick/v1/modules/chapclick-demo-plugin/pages/settings/settings');
    cc_native_assert(rest_do_request($request)->get_status() === 200, 'Consumer REST registration missing.');
    if ($action === 'snapshot') {
        cc_native_assert(file_put_contents($snapshot, serialize($state)) !== false, 'Cannot write disposable snapshot.');
    } else {
        cc_native_assert(file_get_contents($snapshot) === serialize($state), 'Consumer settings or activation state changed.');
    }
    echo "Exact installed files, activation, registration and settings verified ($action).\n";
    return;
}

cc_native_assert(in_array($action, ['upgrade', 'cli', 'cron-off', 'cron-on'], true), 'Unexpected native test action.');
$case = getenv('CHAPCLICK_NATIVE_CASE');
$cron = in_array($action, ['cron-off', 'cron-on'], true);
$target = (string) getenv('CHAPCLICK_NATIVE_TARGET');
$zip = new ZipArchive();
cc_native_assert($zip->open($target, ZipArchive::RDONLY) === true, 'Missing target archive.');
$build = json_decode($zip->getFromName('chapclick-framework/BUILD-INFO.json'), true, 16, JSON_THROW_ON_ERROR);
$zip->close();
$bytes = file_get_contents($target);
cc_native_assert(is_string($bytes), 'Cannot read target.');
$version = $build['version'];
$tag = 'v' . $version;
$asset = 'chapclick-framework-' . $version . '.zip';
$base = 'https://api.github.com/repos/' . ReleaseMetadata::REPOSITORY . '/releases';
$metadataUrl = ReleaseMetadata::assetUrl($version, 'update.json');
$packageUrl = ReleaseMetadata::assetUrl($version, $asset);
$redirect = 'https://release-assets.githubusercontent.com/native-ci-fixture';
$mode = 'valid';
$downloads = 0;
$mock = static function ($pre, $args, $url) use (&$mode, &$downloads, $build, $version, $tag, $asset, $base, $metadataUrl, $packageUrl, $redirect, $bytes, $cron) {
    $response = static fn (int $status, string $body = '', array $headers = []): array => [
        'headers' => $headers, 'body' => $body, 'response' => ['code' => $status, 'message' => 'fixture'], 'cookies' => [],
    ];
    // Deterministic core update check; no network or publication is required by CI.
    if (str_starts_with($url, 'https://api.wordpress.org/plugins/update-check/')) {
        return $response(200, '{"plugins":{},"no_update":{},"translations":[]}');
    }
    if ($cron && str_starts_with($url, 'https://api.wordpress.org/core/version-check/')) {
        return $response(200, '{"offers":[],"translations":[]}');
    }
    if ($cron && str_starts_with($url, 'https://api.wordpress.org/themes/update-check/')) {
        return $response(200, '{"themes":{},"no_update":{},"translations":[]}');
    }
    if ($url === $base . '/latest') {
        return $response(404);
    }
    if (! in_array($url, [$base . '?per_page=20', $metadataUrl, $packageUrl, $redirect], true)) {
        // During cron, allow the actual local WordPress fatal-error scrape only.
        if ($cron && ! str_starts_with($url, 'http://127.0.0.1:8082/')) {
            return new WP_Error('fixture_unexpected_http', 'External traffic is not part of this disposable cron test.');
        }
        return $pre;
    }
    if ($mode === 'offline') {
        return new WP_Error('fixture_offline', 'Simulated network failure');
    }
    if ($mode === 'repository-moved' && $url === $base . '?per_page=20') {
        return $response(301, '', ['location' => 'https://api.github.com/repos/other/chapclick-framework/releases?per_page=20']);
    }
    if ($mode === 'no-update' && $url === $base . '?per_page=20') {
        return $response(200, '[]');
    }
    if ($mode === 'rate-limit') {
        return $response(403, '', ['retry-after' => '60']);
    }
    $package = $mode === 'unsafe-zip' ? str_repeat('x', 1024) : $bytes;
    $metadata = [
        'format' => 1, 'slug' => ReleaseMetadata::SLUG, 'tag' => $tag, 'version' => $version,
        'channel' => 'prerelease', 'commit' => $build['commit'], 'requiresPhp' => $mode === 'incompatible' ? '99.0' : '8.3',
        'requiresWordPress' => '6.9', 'asset' => ['name' => $asset, 'size' => strlen($package), 'sha256' => hash('sha256', $package)],
    ];
    $json = $mode === 'malformed' ? '{invalid' : wp_json_encode($metadata);
    if ($url === $base . '?per_page=20') {
        $assets = [];
        foreach (['update.json' => [strlen($json), hash('sha256', $json)], $asset => [strlen($package), hash('sha256', $package)]] as $name => [$size, $hash]) {
            if ($mode === 'missing-asset' && $name === $asset) {
                continue;
            }
            $assets[] = ['name' => $name, 'size' => $size, 'digest' => 'sha256:' . $hash, 'state' => 'uploaded',
                'browser_download_url' => $mode === 'relocated-asset' ? 'https://github.com/other/chapclick-framework/releases/download/' . $tag . '/' . $name : ReleaseMetadata::assetUrl($version, $name)];
        }
        return $response(200, wp_json_encode([['draft' => false, 'prerelease' => true, 'tag_name' => $tag, 'assets' => $assets]]));
    }
    if ($url === $metadataUrl) {
        return $response(200, $json);
    }
    if ($url === $packageUrl) {
        return $response(302, '', ['location' => $mode === 'redirect' ? 'https://example.invalid/blocked' : $redirect]);
    }
    ++$downloads;
    return $response(200, $mode === 'tamper' ? str_repeat('x', strlen($package)) : $package);
};

add_filter('pre_http_request', $mock, 10, 3);
if (! defined('FS_METHOD')) {
    define('FS_METHOD', 'direct');
}
// Core's scheduled wp_version_check event invokes wp_maybe_auto_update when DOING_CRON.
if ($cron) {
    cc_native_assert($case === 'valid' && ! is_multisite(), 'Cron fixture requires an isolated single site.');
    cc_native_assert(home_url('/') === 'http://127.0.0.1:8082/', 'Cron fixture requires the local loopback server.');
    cc_native_assert(wp_next_scheduled('wp_version_check') !== false, 'Core update cron is not scheduled.');
    define('CHAPCLICK_UPDATE_PRERELEASE', true);
    foreach (['update_core', 'update_plugins', 'update_themes', 'chapclick_release_v1_preview'] as $transient) {
        delete_site_transient($transient);
    }
    $previous = get_site_option('auto_update_plugins', []);
    $enabled = $action === 'cron-on';
    update_site_option('auto_update_plugins', $enabled ? [$plugin] : []);
    add_filter('pre_wp_mail', '__return_true');
    $cronRan = 0;
    $attempts = 0;
    add_action('wp_maybe_auto_update', static function () use (&$cronRan) {
        ++$cronRan;
    }, 1);
    add_action('pre_auto_update', static function ($type, $item) use ($plugin, &$attempts) {
        cc_native_assert($type === 'plugin' && ($item->plugin ?? null) === $plugin, 'Unexpected automatic upgrade in isolated test.');
        ++$attempts;
    }, 10, 2);
    add_action('shutdown', static function () use ($previous, $enabled, &$cronRan, &$attempts, &$downloads) {
        update_site_option('auto_update_plugins', $previous);
        delete_site_transient('chapclick_release_v1_preview');
        delete_site_transient('update_plugins');
        cc_native_assert($cronRan > 0, 'Scheduled core update did not enter the automatic updater.');
        cc_native_assert($enabled ? $attempts === 1 && $downloads > 0 : $attempts === 0 && $downloads === 0, 'Scheduled automatic update did not honor site policy.');
        echo "Scheduled core automatic update policy and transport verified (" . ($enabled ? 'on' : 'off') . ").\n";
    });
    return;
}

// WP-CLI's real plugin update command owns discovery and replacement; keep only the transport fixture attached.
if ($action === 'cli') {
    cc_native_assert($case === 'valid', 'Unexpected CLI fixture case.');
    if (! defined('CHAPCLICK_UPDATE_PRERELEASE')) {
        define('CHAPCLICK_UPDATE_PRERELEASE', true);
    }
    delete_site_transient('chapclick_release_v1_preview');
    delete_site_transient('update_plugins');
    wp_update_plugins();
    $offered = get_site_transient('update_plugins');
    cc_native_assert(($offered->response[$plugin]->new_version ?? null) === $version, 'CLI fixture discovery failed.');
    add_action('shutdown', static function () use (&$downloads) {
        cc_native_assert($downloads > 0, 'CLI command did not fetch the verified package.');
        delete_site_transient('chapclick_release_v1_preview');
        delete_site_transient('update_plugins');
    });
    return;
}

$injected = false;
$failAfterInstall = static function ($response, $extra) use ($plugin, $target, &$injected) {
    if (($extra['plugin'] ?? null) !== $plugin || is_wp_error($response)) {
        return $response;
    }
    // Prove the new files actually reached the destination before asking core to restore its backup.
    cc_native_verify_zip($target);
    $injected = true;
    return new WP_Error('chapclick_fixture_post_install', 'Disposable post-install failure');
};
try {
    delete_site_transient('chapclick_release_v1_stable');
    delete_site_transient('chapclick_release_v1_preview');
    delete_site_transient('update_plugins');
    wp_update_plugins();
    $stable = get_site_transient('update_plugins');
    cc_native_assert(! isset($stable->response[$plugin]), 'Default stable channel offered a preview.');
    define('CHAPCLICK_UPDATE_PRERELEASE', true);
    delete_site_transient('update_plugins');
    wp_update_plugins();
    $offered = get_site_transient('update_plugins');
    cc_native_assert(($offered->response[$plugin]->new_version ?? null) === $version, 'Core update discovery failed.');
    cc_native_assert(($offered->response[$plugin]->package ?? null) === $packageUrl, 'Core update URL mismatch.');
    if ($case === 'valid') {
        // Test WordPress's actual automatic-update decision, not a ChapClick-specific substitute.
        $auto = new WP_Automatic_Updater();
        $previous = get_site_option('auto_update_plugins', []);
        try {
            update_site_option('auto_update_plugins', []);
            cc_native_assert(! $auto->should_update('plugin', $offered->response[$plugin], WP_PLUGIN_DIR), 'Automatic update forced while opted out.');
            update_site_option('auto_update_plugins', [$plugin]);
            cc_native_assert($auto->should_update('plugin', $offered->response[$plugin], WP_PLUGIN_DIR), 'Native automatic opt-in not honored.');
            $offer = clone $offered->response[$plugin];
            $offer->requires_php = '99.0';
            cc_native_assert(! $auto->should_update('plugin', $offer, WP_PLUGIN_DIR), 'Incompatible automatic update accepted.');
        } finally {
            update_site_option('auto_update_plugins', $previous);
        }
        echo "Native automatic-update opt-in/out and compatibility decision verified.\n";
    }
    $mode = $case;
    if ($case === 'post-install') {
        add_filter('upgrader_post_install', $failAfterInstall, 100, 2);
    }
    $skin = new Automatic_Upgrader_Skin();
    $upgrader = new Plugin_Upgrader($skin);
    $results = $upgrader->bulk_upgrade([$plugin]);
    $result = is_array($results) ? ($results[$plugin] ?? null) : $results;
    if ($case === 'valid') {
        cc_native_assert(is_array($result) && $downloads > 0, 'Native package replacement failed: ' . implode(' / ', $skin->get_upgrade_messages()));
        cc_native_verify_zip($target);
    } elseif ($case === 'post-install') {
        cc_native_assert($injected && $downloads > 0 && is_wp_error($result) && $result->get_error_code() === 'chapclick_fixture_post_install', 'Expected injected failure after installing verified files.');
    } else {
        cc_native_assert(is_wp_error($result) && $result->get_error_code() === 'chapclick_update_verification_failed', 'Expected verification denial before replacement: ' . $case);
    }
    echo "Native core upgrader case passed ($case).\n";
} finally {
    remove_filter('upgrader_post_install', $failAfterInstall, 100);
    remove_filter('pre_http_request', $mock, 10);
    delete_site_transient('chapclick_release_v1_stable');
    delete_site_transient('chapclick_release_v1_preview');
    delete_site_transient('update_plugins');
}
