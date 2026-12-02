<?php

// Real WordPress REST dispatch and Options API; disposable CI site only.
function cc_settings_assert(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

function cc_settings_call(string $method, string $module, ?string $body = null, string $type = 'application/json'): WP_REST_Response
{
    $request = new WP_REST_Request($method, '/chapclick/v1/modules/' . $module . '/pages/settings/settings');
    if ($body !== null) {
        $request->set_header('Content-Type', $type);
        $request->set_body($body);
    }
    return rest_do_request($request);
}

function cc_settings_body(array $values, int $version = 1): string
{
    return wp_json_encode(['schemaVersion' => 1, 'settingsVersion' => $version, 'values' => (object) $values]);
}

$module = 'chapclick-demo-plugin';
$addon = 'chapclick-demo-addon';
$key = 'chapclick_s_' . hash('sha256', $module . ':settings');
$addonKey = 'chapclick_s_' . hash('sha256', $addon . ':settings');
$admin = get_current_user_id();
cc_settings_assert(current_user_can('manage_options'), 'Expected admin.');
cc_settings_assert(get_option($key, null) === null, 'Expected fresh test option.');

try {
    // Identity must come exclusively from the matched route, not query/body params.
    $shadow = new WP_REST_Request('GET', '/chapclick/v1/modules/' . $module . '/pages/settings/settings');
    $shadow->set_query_params(['module' => $addon, 'page' => 'unknown']);
    $shadowResponse = rest_do_request($shadow);
    cc_settings_assert($shadowResponse->get_status() === 200, 'Query identity shadowing changed route.');
    cc_settings_assert($shadowResponse->get_data()['schema']['module'] === $module, 'Query shadowed module.');

    $get = cc_settings_call('GET', $module);
    cc_settings_assert($get->get_status() === 200, 'GET failed.');
    cc_settings_assert($get->get_data()['values']->site_name === 'ChapClick', 'Defaults incorrect.');
    cc_settings_assert($get->get_headers()['Cache-Control'] === 'no-store', 'Missing cache policy.');
    cc_settings_assert(get_option($key, null) === null, 'GET must not write.');

    $valid = ['site_name' => '<b>Test</b>', 'enabled' => true, 'mode' => 'advanced', 'description' => "First\nSecond"];
    $response = cc_settings_call('PUT', $module, cc_settings_body($valid));
    cc_settings_assert($response->get_status() === 200, 'Valid save failed.');
    $stored = get_option($key);
    cc_settings_assert($stored['values']['site_name'] === 'Test', 'Text sanitization failed.');
    cc_settings_assert($stored['values']['description'] === "First\nSecond", 'Textarea newline lost.');
    cc_settings_assert(! array_key_exists($key, wp_load_alloptions()), 'Settings option autoloaded.');

    $updates = 0;
    $listener = static function () use (&$updates): void {
        ++$updates;
    };
    add_action('update_option_' . $key, $listener);
    $response = cc_settings_call('PUT', $module, cc_settings_body($valid));
    remove_action('update_option_' . $key, $listener);
    cc_settings_assert($response->get_status() === 200 && $updates === 0, 'No-op save failed or wrote again.');

    foreach ([
        [cc_settings_body(['site_name' => '', 'enabled' => true, 'mode' => 'basic']), 422],
        [cc_settings_body(['site_name' => 'Test', 'enabled' => 'false']), 422],
        [cc_settings_body(['site_name' => 'Test', 'enabled' => true, 'mode' => 'bad']), 422],
        [cc_settings_body(['site_name' => 'Test', 'enabled' => true]), 422],
        [cc_settings_body(['site_name' => 'Test', 'enabled' => false, 'other' => 1]), 400],
        [cc_settings_body($valid, 2), 409],
        ['{"schemaVersion":1,"settingsVersion":1,"values":[]}', 400],
        ['{"schemaVersion":"1","settingsVersion":1,"values":{}}', 400],
        ['{"schemaVersion":1,"settingsVersion":1,"values":{},"module":"other"}', 400],
        [cc_settings_body(['site_name' => str_repeat('x', 263000), 'enabled' => false]), 413],
    ] as [$body, $status]) {
        $bad = cc_settings_call('PUT', $module, $body);
        cc_settings_assert($bad->get_status() === $status, 'Unexpected invalid request status: ' . $bad->get_status() . ' expected ' . $status);
        cc_settings_assert(get_option($key) === $stored, 'Invalid request modified option.');
    }
    cc_settings_assert(cc_settings_call('PUT', $module, cc_settings_body($valid), 'text/plain')->get_status() === 400, 'Wrong content type accepted.');

    // Hidden controller retains advanced, so description is still an active field.
    $hidden = cc_settings_call('PUT', $module, cc_settings_body([
        'site_name' => 'Test', 'enabled' => false, 'mode' => ['forged'], 'description' => 'Preserved mode',
    ]));
    cc_settings_assert($hidden->get_status() === 200 && $hidden->get_data()['values']->mode === 'advanced', 'Hidden controller was overwritten.');
    $basic = cc_settings_call('PUT', $module, cc_settings_body([
        'site_name' => 'Test', 'enabled' => true, 'mode' => 'basic', 'description' => ['forged'],
    ]));
    cc_settings_assert($basic->get_status() === 200 && $basic->get_data()['values']->description === 'Preserved mode', 'Hidden field lost.');

    $before = get_option($key);
    $denyWrite = static fn ($value, $old) => $old;
    add_filter('pre_update_option_' . $key, $denyWrite, 10, 2);
    $failed = cc_settings_call('PUT', $module, cc_settings_body(['site_name' => 'Other', 'enabled' => true, 'mode' => 'basic']));
    remove_filter('pre_update_option_' . $key, $denyWrite, 10);
    cc_settings_assert($failed->get_status() === 500 && get_option($key) === $before, 'Failed write reported success.');

    $second = cc_settings_call('PUT', $addon, cc_settings_body(['site_name' => 'Independent']));
    cc_settings_assert($second->get_status() === 200 && get_option($key) === $before, 'Consumer isolation failed.');

    $reader = get_user_by('login', 'chapclick-reader');
    wp_set_current_user($reader->ID);
    cc_settings_assert(cc_settings_call('GET', $module)->get_status() === 403, 'Subscriber GET authorized.');
    cc_settings_assert(cc_settings_call('PUT', $module, cc_settings_body($valid))->get_status() === 403, 'Subscriber PUT authorized.');
    wp_set_current_user(0);
    cc_settings_assert(cc_settings_call('GET', $module)->get_status() === 401, 'Anonymous GET authorized.');
    wp_set_current_user($admin);
    cc_settings_assert(get_option($key) === $before, 'Unauthorized request changed storage.');
    cc_settings_assert(cc_settings_call('GET', 'unknown-module')->get_status() === 404, 'Unknown module accepted.');

    update_option($key, ['settingsVersion' => 2, 'values' => $before['values']], false);
    cc_settings_assert(cc_settings_call('GET', $module)->get_status() === 409, 'Version guard failed.');
    cc_settings_assert(cc_settings_call('PUT', $module, cc_settings_body($valid))->get_status() === 409, 'Version downgrade accepted.');
    cc_settings_assert(get_option($key)['settingsVersion'] === 2, 'Version downgrade wrote.');
    update_option($key, ['settingsVersion' => 1, 'values' => ['unknown' => 'keep']], false);
    cc_settings_assert(cc_settings_call('GET', $module)->get_status() === 409, 'Unknown stored field silently accepted.');
    update_option($key, ['settingsVersion' => 1, 'values' => ['enabled' => 'true']], false);
    cc_settings_assert(cc_settings_call('GET', $module)->get_status() === 500, 'Wrong stored type accepted.');
    update_option($key, ['settingsVersion' => 1, 'values' => ['site_name' => str_repeat('x', 250001)]], false);
    cc_settings_assert(cc_settings_call('GET', $module)->get_status() === 500, 'Oversized stored document accepted.');
    update_option($key, 'corrupt', false);
    cc_settings_assert(cc_settings_call('GET', $module)->get_status() === 500, 'Malformed option accepted.');
    cc_settings_assert(get_option($key) === 'corrupt', 'Corrupt storage silently overwritten.');

    // The smoke harness verifies this second consumer survives deactivation.
    echo "Settings REST, authorization, validation, storage and isolation checks passed.\n";
} finally {
    wp_set_current_user($admin);
    delete_option($key);
}
