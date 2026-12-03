<?php

// Real disposable WordPress site: list shape, canonicalization, no-write and migration.
use Chapclick\Contracts\MigrationRuntime;

function cc_extended_assert(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

$runtime = $GLOBALS['chapclick_reader_runtime'] ?? null;
cc_extended_assert($runtime instanceof MigrationRuntime && $runtime->supportsApi('1.5.0', '2.0.0'), 'Extended API missing.');
cc_extended_assert(current_user_can('manage_options'), 'Expected disposable administrator.');
$module = 'extended-fields-fixture';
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
cc_extended_assert(get_option($key, null) === null, 'Expected empty disposable fixture.');
try {
    cc_extended_assert($runtime->settings($module, 'settings')->getStringList('tags') === ['php'], 'List default missing.');
    cc_extended_assert($call('GET')->get_status() === 200 && get_option($key, null) === null, 'GET wrote.');
    $valid = ['enabled' => true, 'tags' => ['react', 'php'], 'color' => '#aabbcc', 'date' => '2024-02-29', 'time' => '12:30', 'opacity' => 55];
    cc_extended_assert($call('PUT', $valid)->get_status() === 200, 'Valid save failed.');
    $stored = get_option($key);
    cc_extended_assert($stored['values']['tags'] === ['php', 'react'] && $stored['values']['color'] === '#AABBCC', 'Noncanonical list/color saved.');
    cc_extended_assert($runtime->settings($module, 'settings')->getStringList('tags') === ['php', 'react'], 'Reader list mismatch.');
    cc_extended_assert(! array_key_exists($key, wp_load_alloptions()), 'Settings autoloaded.');
    $writes = 0;
    $listener = static function () use (&$writes): void { ++$writes; };
    add_action('update_option_' . $key, $listener);
    try {
        cc_extended_assert($call('PUT', $valid)->get_status() === 200 && $writes === 0, 'Canonical no-op wrote.');
    } finally {
        remove_action('update_option_' . $key, $listener);
    }
    foreach (['tags' => [[], ['php','php'], ['unknown'], ['php','react','wp'], [['php']], (object) ['0' => 'php'], 'php', null],
        'color' => ['red', '#12345678'], 'date' => ['2025-02-29', '2029-01-01'], 'time' => ['24:00', '17:31'], 'opacity' => [52, '55', null]] as $field => $badValues) {
        foreach ($badValues as $bad) {
            cc_extended_assert($call('PUT', array_replace($valid, [$field => $bad]))->get_status() === 422, 'Invalid field accepted: ' . $field);
            cc_extended_assert(get_option($key) === $stored, 'Rejected field changed storage.');
        }
    }
    cc_extended_assert($call('PUT', array_replace($valid, ['enabled' => false, 'tags' => ['forged']]))->get_status() === 200, 'Hidden save failed.');
    cc_extended_assert($runtime->settings($module, 'settings')->getStringList('tags') === ['php','react'], 'Hidden list overwritten.');
    $old = ['settingsVersion' => 1, 'values' => ['legacy_tag' => 'react']];
    update_option($key, $old, false);
    cc_extended_assert($runtime->migrate($module, 'settings')->status === 'planned' && get_option($key) === $old, 'Dry run wrote.');
    cc_extended_assert($runtime->migrate($module, 'settings', false)->status === 'migrated', 'List migration failed.');
    cc_extended_assert($runtime->settings($module, 'settings')->getStringList('tags') === ['react'], 'Migrated list unavailable.');
    $corrupt = get_option($key);
    $corrupt['values']['tags'] = ['react','php'];
    update_option($key, $corrupt, false);
    cc_extended_assert($call('GET')->get_status() === 500 && get_option($key) === $corrupt, 'Corrupt list silently repaired.');
} finally {
    delete_option($key);
}
echo "Extended field list, color, date, time, slider REST, typed options, reader, hidden values, rejected writes and migration verified.\n";
