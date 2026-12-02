<?php

// Real WordPress options, migration API, database lock and REST regression.
use Chapclick\Contracts\MigrationException;
use Chapclick\Contracts\MigrationRuntime;

function cc_migration_assert(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

function cc_migration_error(string $reason, Closure $call): void
{
    try {
        $call();
        throw new RuntimeException('Unexpected migration success.');
    } catch (MigrationException $exception) {
        cc_migration_assert($exception->reason === $reason, 'Unexpected migration error: ' . $exception->reason);
    }
}

$runtime = $GLOBALS['chapclick_reader_runtime'] ?? null;
cc_migration_assert($runtime instanceof MigrationRuntime && $runtime->supportsApi('1.3.0', '2.0.0'), 'Migration runtime unavailable.');
$module = 'migration-fixture';
$key = 'chapclick_s_' . hash('sha256', $module . ':settings');
$route = '/chapclick/v1/modules/' . $module . '/pages/settings/settings';
$old = ['settingsVersion' => 1, 'values' => ['legacy' => 'Old']];
$admin = get_current_user_id();
cc_migration_assert(get_option($key, null) === null, 'Expected disposable empty fixture.');
try {
    cc_migration_assert($runtime->migrate($module, 'settings', false)->status === 'absent', 'Absent document initialized.');
    add_option($key, $old, '', false);
    cc_migration_assert(rest_do_request(new WP_REST_Request('GET', $route))->get_status() === 409, 'Old document exposed by REST.');
    $plan = $runtime->migrate($module, 'settings');
    cc_migration_assert($plan->status === 'planned' && $plan->steps === 2 && $plan->dryRun, 'Dry run failed.');
    cc_migration_assert(get_option($key) === $old, 'Dry run wrote data.');
    wp_set_current_user(0);
    cc_migration_error('forbidden', fn () => $runtime->migrate($module, 'settings', false));
    wp_set_current_user($admin);

    // A separate DB session owns the same per-document lock. Neither migration nor REST
    // may write while a cooperating writer holds it.
    global $wpdb;
    $name = 'cc:' . substr(hash('sha256', DB_NAME . ':' . $wpdb->options . ':' . $key), 0, 61);
    $other = new wpdb(DB_USER, DB_PASSWORD, DB_NAME, DB_HOST);
    cc_migration_assert((string) $other->get_var($other->prepare('SELECT GET_LOCK(%s, 0)', $name)) === '1', 'Second connection failed to lock.');
    try {
        cc_migration_error('lock_busy', fn () => $runtime->migrate($module, 'settings', false));
        cc_migration_assert(get_option($key) === $old, 'Lock contention changed data.');
    } finally {
        $other->get_var($other->prepare('SELECT RELEASE_LOCK(%s)', $name));
        $other->close();
    }

    $deny = static fn ($value, $previous) => $previous;
    add_filter('pre_update_option_' . $key, $deny, 10, 2);
    try {
        cc_migration_error('commit_uncertain', fn () => $runtime->migrate($module, 'settings', false));
        cc_migration_assert(get_option($key) === $old, 'Denied update changed source.');
    } finally {
        remove_filter('pre_update_option_' . $key, $deny, 10);
    }
    $result = $runtime->migrate($module, 'settings', false);
    cc_migration_assert($result->status === 'migrated' && $result->targetVersion === 3, 'Migration failed.');
    cc_migration_assert($runtime->settings($module, 'settings')->getString('name') === 'Old', 'Migrated name unavailable.');
    cc_migration_assert($runtime->settings($module, 'settings')->getBoolean('enabled') === false, 'False lost.');
    cc_migration_assert($runtime->migrate($module, 'settings', false)->status === 'current', 'Migration not idempotent.');
    cc_migration_assert(! array_key_exists($key, wp_load_alloptions()), 'Migration enabled autoload.');
    cc_migration_assert(rest_do_request(new WP_REST_Request('GET', $route))->get_status() === 200, 'Migrated REST GET failed.');
    // Lock normal PUT as well; the version-changing path and normal writer cooperate.
    $request = new WP_REST_Request('PUT', $route);
    $request->set_header('Content-Type', 'application/json');
    $request->set_body(wp_json_encode(['schemaVersion' => 1, 'settingsVersion' => 3, 'values' => ['name' => 'New', 'enabled' => true]]));
    $other = new wpdb(DB_USER, DB_PASSWORD, DB_NAME, DB_HOST);
    cc_migration_assert((string) $other->get_var($other->prepare('SELECT GET_LOCK(%s, 0)', $name)) === '1', 'Second lock failed.');
    try {
        cc_migration_assert(rest_do_request($request)->get_status() === 500, 'REST write ignored lock.');
        cc_migration_assert($runtime->settings($module, 'settings')->getString('name') === 'Old', 'Contended PUT changed data.');
    } finally {
        $other->get_var($other->prepare('SELECT RELEASE_LOCK(%s)', $name));
        $other->close();
    }
    cc_migration_assert(rest_do_request($request)->get_status() === 200, 'REST write after release failed.');
    cc_migration_assert($runtime->settings($module, 'settings')->getString('name') === 'New', 'New value not readable.');
    update_option($key, ['settingsVersion' => 4, 'values' => ['name' => 'Future']], false);
    cc_migration_error('downgrade_forbidden', fn () => $runtime->migrate($module, 'settings', false));
    cc_migration_assert(get_option($key)['settingsVersion'] === 4, 'Future document overwritten.');
    update_option($key, 'corrupt', false);
    cc_migration_error('storage_failed', fn () => $runtime->migrate($module, 'settings', false));
    cc_migration_assert(get_option($key) === 'corrupt', 'Corrupt document overwritten.');
    echo "Migration dry-run, two-step upgrade, locking, failed write, REST and version guards passed.\n";
} finally {
    wp_set_current_user($admin);
    delete_option($key);
}
