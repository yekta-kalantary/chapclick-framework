<?php

// Real ZIP replacement, invoked only by the disposable smoke harness.
function cc_rollback_assert(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

function cc_rollback_request(string $method, ?string $value = null): WP_REST_Response
{
    $request = new WP_REST_Request($method, '/chapclick/v1/modules/chapclick-demo-plugin/pages/settings/settings');
    if ($method === 'PUT') {
        $request->set_header('Content-Type', 'application/json');
        $request->set_body(wp_json_encode([
            'schemaVersion' => 1,
            'settingsVersion' => 1,
            'values' => ['site_name' => $value, 'enabled' => true, 'mode' => 'basic'],
        ]));
    }
    return rest_do_request($request);
}

$mode = getenv('CHAPCLICK_ROLLBACK_MODE');
cc_rollback_assert(current_user_can('manage_options'), 'Expected disposable admin.');
if ($mode === 'seed') {
    cc_rollback_assert(cc_rollback_request('PUT', 'Before rollback')->get_status() === 200, 'Seed failed.');
} elseif ($mode === 'old') {
    $response = cc_rollback_request('GET');
    cc_rollback_assert($response->get_status() === 200, 'Previous candidate cannot read.');
    cc_rollback_assert($response->get_data()['values']->site_name === 'Before rollback', 'Rollback lost settings.');
    cc_rollback_assert(cc_rollback_request('PUT', 'After rollback')->get_status() === 200, 'Previous candidate cannot save.');
} elseif ($mode === 'new') {
    $response = cc_rollback_request('GET');
    cc_rollback_assert($response->get_status() === 200, 'Re-upgrade cannot read.');
    cc_rollback_assert($response->get_data()['values']->site_name === 'After rollback', 'Re-upgrade lost settings.');
} else {
    throw new RuntimeException('Unexpected rollback mode.');
}
$key = 'chapclick_s_' . hash('sha256', 'chapclick-demo-addon:settings');
cc_rollback_assert(get_option($key)['values']['site_name'] === 'Independent', 'Independent consumer modified.');
echo "Candidate rollback check passed ($mode).\n";
