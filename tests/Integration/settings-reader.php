<?php

// Real Options API, registered runtime and REST; disposable test site only.
use Chapclick\Contracts\SettingsReadException;
use Chapclick\Contracts\SettingsRuntime;

function cc_reader_assert(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

function cc_reader_error(string $reason, Closure $call): void
{
    try {
        $call();
        throw new RuntimeException('Unexpected reader success.');
    } catch (SettingsReadException $exception) {
        cc_reader_assert($exception->reason === $reason, 'Unexpected read failure: ' . $exception->reason);
    }
}

$runtime = $GLOBALS['chapclick_reader_runtime'] ?? null;
cc_reader_assert($runtime instanceof SettingsRuntime && $runtime->supportsApi('1.2.0', '2.0.0'), 'Reader API not ready.');
cc_reader_assert(($GLOBALS['chapclick_reader_early'] ?? '') === 'not_ready', 'Early read was not rejected.');
$module = 'chapclick-demo-plugin';
$key = 'chapclick_s_' . hash('sha256', $module . ':settings');
$route = '/chapclick/v1/modules/' . $module . '/pages/settings/settings';
$admin = get_current_user_id();
cc_reader_assert(get_option($key, null) === null, 'Expected clean reader test option.');
try {
    wp_set_current_user(0);
    $snapshot = $runtime->settings($module, 'settings');
    cc_reader_assert($snapshot->getString('site_name') === 'ChapClick', 'Default not returned.');
    cc_reader_assert($snapshot->getBoolean('enabled') === true, 'Boolean default missing.');
    cc_reader_assert(apply_filters('chapclick-demo-plugin/enabled', false) === true, 'Consumer feature flag failed.');
    cc_reader_assert(get_option($key, null) === null, 'Read unexpectedly wrote an option.');
    cc_reader_assert(rest_do_request(new WP_REST_Request('GET', $route))->get_status() === 401, 'Anonymous REST access changed.');
    cc_reader_error('not_found', fn () => $runtime->settings('missing', 'settings'));
    cc_reader_error('unknown_field', fn () => $snapshot->get('missing'));
    cc_reader_error('type_mismatch', fn () => $snapshot->getBoolean('site_name'));

    wp_set_current_user($admin);
    $request = new WP_REST_Request('PUT', $route);
    $request->set_header('Content-Type', 'application/json');
    $request->set_body(wp_json_encode([
        'schemaVersion' => 1,
        'settingsVersion' => 1,
        'values' => ['site_name' => '<b>Reader saved</b>', 'enabled' => false],
    ]));
    cc_reader_assert(rest_do_request($request)->get_status() === 200, 'REST seed failed.');
    $stored = get_option($key);
    wp_set_current_user(0);
    $fresh = $runtime->settings($module, 'settings');
    cc_reader_assert($fresh->getString('site_name') === 'Reader saved', 'Canonical save not observed.');
    cc_reader_assert($fresh->getBoolean('enabled') === false, 'False value lost.');
    cc_reader_assert($fresh->getString('mode') === 'basic', 'Hidden baseline lost.');
    cc_reader_assert($snapshot->getString('site_name') === 'ChapClick', 'Snapshot changed after write.');
    cc_reader_assert($runtime->settings('chapclick-demo-addon', 'settings')->getString('site_name') === 'Independent', 'Module data mixed.');
    cc_reader_assert(apply_filters('chapclick-demo-plugin/enabled', true) === false, 'Consumer did not observe latest false.');
    $subscriber = get_user_by('login', 'chapclick-reader');
    wp_set_current_user($subscriber->ID);
    cc_reader_assert($runtime->settings($module, 'settings')->getBoolean('enabled') === false, 'Trusted PHP reader incorrectly requires admin.');
    cc_reader_assert(rest_do_request(new WP_REST_Request('GET', $route))->get_status() === 403, 'Subscriber REST GET bypassed.');
    cc_reader_assert(rest_do_request($request)->get_status() === 403, 'Subscriber REST PUT bypassed.');
    cc_reader_assert(get_option($key) === $stored, 'Read/denied requests modified data.');

    wp_set_current_user($admin);
    foreach ([
        [['settingsVersion' => 2, 'values' => $stored['values']], 'migration_required'],
        [['settingsVersion' => 1, 'values' => ['obsolete' => 'keep']], 'migration_required'],
        [['settingsVersion' => 1, 'values' => ['enabled' => 'false']], 'storage_failed'],
        [['settingsVersion' => 1, 'values' => ['site_name' => '<b>Bad</b>']], 'storage_failed'],
        ['malformed', 'storage_failed'],
    ] as [$bad, $reason]) {
        update_option($key, $bad, false);
        cc_reader_error($reason, fn () => $runtime->settings($module, 'settings'));
        cc_reader_assert(get_option($key) === $bad, 'Invalid option silently changed.');
        cc_reader_assert(apply_filters('chapclick-demo-plugin/enabled', true) === false, 'Corrupt storage enabled consumer feature.');
    }
    echo "Trusted PHP settings reader, canonical values, REST authorization and no-write checks passed.\n";
} finally {
    wp_set_current_user($admin);
    delete_option($key);
}
