<?php

// Execute only on an isolated network with two sites, via WP-CLI.
function cc_network_assert(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

function cc_network_request(string $method, string $module, ?string $name = null): WP_REST_Response
{
    $request = new WP_REST_Request($method, '/chapclick/v1/modules/' . $module . '/pages/settings/settings');
    if ($method === 'PUT') {
        $request->set_header('Content-Type', 'application/json');
        $request->set_body(wp_json_encode([
            'schemaVersion' => 1,
            'settingsVersion' => 1,
            'values' => ['site_name' => $name, 'enabled' => true, 'mode' => 'basic'],
        ]));
    }
    return rest_do_request($request);
}

cc_network_assert(is_multisite(), 'Expected isolated multisite.');
$mode = getenv('CHAPCLICK_NETWORK_MODE');
$primary = get_main_site_id();
$site = get_current_blog_id();
$module = 'chapclick-demo-plugin';
$addon = 'chapclick-demo-addon';
$key = 'chapclick_s_' . hash('sha256', $module . ':settings');
$other = (int) get_sites(['fields' => 'ids', 'site__not_in' => [$site], 'number' => 1])[0];
cc_network_assert(current_user_can('manage_options'), 'Expected site administrator.');

if ($mode === 'primary') {
    cc_network_assert($site === $primary, 'Wrong primary site.');
    cc_network_assert(cc_network_request('GET', $addon)->get_status() === 404, 'Inactive consumer registered on primary.');
    cc_network_assert(cc_network_request('PUT', $module, 'Primary')->get_status() === 200, 'Primary write failed.');
} elseif ($mode === 'secondary') {
    cc_network_assert($site !== $primary, 'Wrong secondary site.');
    cc_network_assert(cc_network_request('GET', $addon)->get_status() === 200, 'Site-local add-on missing.');
    cc_network_assert(cc_network_request('GET', $module)->get_data()['values']->site_name === 'ChapClick', 'Primary data leaked.');
    cc_network_assert(cc_network_request('PUT', $module, 'Secondary')->get_status() === 200, 'Secondary write failed.');
} elseif ($mode === 'verify') {
    cc_network_assert(cc_network_request('GET', $module)->get_data()['values']->site_name === 'Primary', 'Secondary overwrote primary.');
} else {
    throw new RuntimeException('Invalid test mode.');
}

$runtime = $GLOBALS['chapclick_reader_runtime'] ?? null;
cc_network_assert($runtime instanceof \Chapclick\Contracts\SettingsRuntime, 'Reader runtime missing.');
$expected = $mode === 'secondary' ? 'Secondary' : 'Primary';
cc_network_assert($runtime->settings($module, 'settings')->getString('site_name') === $expected, 'Reader site identity mismatch.');
$migrationKey = 'chapclick_s_' . hash('sha256', 'migration-fixture:settings');
if ($mode !== 'verify') {
    add_option($migrationKey, ['settingsVersion' => 1, 'values' => ['legacy' => $expected]], '', false);
    cc_network_assert($runtime instanceof \Chapclick\Contracts\MigrationRuntime, 'Migration runtime missing.');
    cc_network_assert($runtime->migrate('migration-fixture', 'settings', false)->status === 'migrated', 'Site migration failed.');
}
cc_network_assert($runtime->settings('migration-fixture', 'settings')->getString('name') === $expected, 'Migrated site values leaked.');
switch_to_blog($other);
try {
    $before = get_option($key, null);
    try {
        $runtime->migrate('migration-fixture', 'settings', false);
        throw new RuntimeException('Switched site migration succeeded.');
    } catch (\Chapclick\Contracts\MigrationException $exception) {
        cc_network_assert($exception->reason === 'site_mismatch', 'Wrong migration scope error.');
    }
    try {
        $runtime->settings($module, 'settings');
        throw new RuntimeException('Reader exposed a switched site.');
    } catch (\Chapclick\Contracts\SettingsReadException $exception) {
        cc_network_assert($exception->reason === 'site_mismatch', 'Unexpected site guard error.');
    }
    cc_network_assert(cc_network_request('GET', $module)->get_status() === 404, 'Switched registry exposed foreign site.');
    cc_network_assert(cc_network_request('PUT', $module, 'Forbidden')->get_status() === 404, 'Switched registry wrote foreign site.');
    cc_network_assert(get_option($key, null) === $before, 'Switched request mutated storage.');
} finally {
    restore_current_blog();
}
cc_network_assert(get_current_blog_id() === $site, 'Site context was not restored.');
cc_network_assert($runtime->settings($module, 'settings')->getString('site_name') === $expected, 'Reader did not recover original site.');
cc_network_assert(cc_network_request('GET', $module)->get_status() === 200, 'Original registry not restored.');

// Network admin UI is deliberately excluded. REST remains site-local.
require_once ABSPATH . 'wp-admin/includes/admin.php';
set_current_screen('dashboard-network');
ob_start();
do_action('admin_menu', '');
ob_end_clean();
cc_network_assert(is_network_admin(), 'Expected network admin context.');
$slug = 'chapclick-' . hash('sha256', $module . ':settings');
cc_network_assert(! has_action(get_plugin_page_hookname($slug, '')), 'Network admin page unexpectedly registered.');
echo "Multisite isolation and switch guard passed ($mode).\n";
