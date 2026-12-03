<?php

// Disposable WP real REST, Options API, reader and explicit migration.
use Chapclick\Contracts\MigrationRuntime;

function cc_advanced_assert(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

$runtime = $GLOBALS['chapclick_reader_runtime'] ?? null;
cc_advanced_assert($runtime instanceof MigrationRuntime && $runtime->supportsApi('1.4.0', '2.0.0'), 'Advanced API missing.');
cc_advanced_assert(current_user_can('manage_options'), 'Expected disposable administrator.');
$module = 'advanced-fields-fixture';
$key = 'chapclick_s_' . hash('sha256', $module . ':settings');
$route = '/chapclick/v1/modules/' . $module . '/pages/settings/settings';
$call = static function (string $method, ?array $values = null) use ($route): WP_REST_Response {
    $request = new WP_REST_Request($method, $route);
    if ($values !== null) {
        $request->set_header('Content-Type', 'application/json');
        $request->set_body(wp_json_encode(['schemaVersion' => 1, 'settingsVersion' => 2, 'values' => (object) $values]));
    }
    return rest_do_request($request);
};
cc_advanced_assert(get_option($key, null) === null, 'Expected empty disposable fixture.');
try {
    $defaults = $runtime->settings($module, 'settings');
    cc_advanced_assert($defaults->getNumber('amount') === 0 && ! $defaults->getBoolean('accept'), 'Zero or false default lost.');
    cc_advanced_assert($call('GET')->get_status() === 200 && get_option($key, null) === null, 'GET unexpectedly wrote.');
    $valid = ['amount' => 0.5, 'email' => 'person@example.test', 'website' => 'https://example.test/a?x=1&y=2',
        'mode' => 'advanced', 'enabled' => true, 'accept' => true, 'detail' => 'Keep'];
    cc_advanced_assert($call('PUT', $valid)->get_status() === 200, 'Valid advanced save failed.');
    $stored = get_option($key);
    cc_advanced_assert($stored['values']['amount'] === 0.5 && $stored['values']['email'] === $valid['email'], 'Typed persistence failed.');
    cc_advanced_assert($runtime->settings($module, 'settings')->getNumber('amount') === 0.5, 'Typed reader mismatch.');
    cc_advanced_assert(! array_key_exists($key, wp_load_alloptions()), 'Advanced settings autoloaded.');
    $writes = 0;
    $listener = static function () use (&$writes): void { ++$writes; };
    add_action('update_option_' . $key, $listener);
    try {
        cc_advanced_assert($call('PUT', $valid)->get_status() === 200 && $writes === 0, 'No-op performed a write.');
    } finally {
        remove_action('update_option_' . $key, $listener);
    }
    foreach (['amount' => [0.3, '0.5', true, null], 'email' => ['a..b@example.test', ''], 'website' => ['javascript:alert(1)', 'https://user@example.test'], 'mode' => ['unknown', null], 'accept' => [false, 'true']] as $field => $badValues) {
        foreach ($badValues as $bad) {
            cc_advanced_assert($call('PUT', array_replace($valid, [$field => $bad]))->get_status() === 422, 'Invalid field accepted: ' . $field);
            cc_advanced_assert(get_option($key) === $stored, 'Rejected field changed storage.');
        }
    }
    $hidden = array_replace($valid, ['amount' => 0, 'enabled' => false, 'email' => ['forged'], 'detail' => ['forged']]);
    cc_advanced_assert($call('PUT', $hidden)->get_status() === 200, 'Hidden field save failed.');
    $snapshot = $runtime->settings($module, 'settings');
    cc_advanced_assert($snapshot->getNumber('amount') === 0 && $snapshot->getString('email') === $valid['email'] && $snapshot->getString('detail') === 'Keep', 'Hidden baseline overwritten.');
    $old = ['settingsVersion' => 1, 'values' => ['legacy_email' => 'legacy@example.test']];
    update_option($key, $old, false);
    cc_advanced_assert($runtime->migrate($module, 'settings')->status === 'planned' && get_option($key) === $old, 'Numeric migration dry run wrote.');
    cc_advanced_assert($runtime->migrate($module, 'settings', false)->status === 'migrated', 'Numeric migration failed.');
    cc_advanced_assert($runtime->settings($module, 'settings')->getNumber('amount') === 0.25, 'Migrated number unavailable.');
    $corrupt = get_option($key);
    $corrupt['values']['amount'] = '0.25';
    update_option($key, $corrupt, false);
    cc_advanced_assert($call('GET')->get_status() === 500 && get_option($key) === $corrupt, 'Corrupt number silently repaired.');
} finally {
    delete_option($key);
}
echo "Advanced fields REST, typed options, reader, hidden values, no-op, rejected writes and explicit migration verified.\n";
