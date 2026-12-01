<?php

// Run with WP-CLI eval-file against a disposable WordPress install only.
function chapclick_test_check(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

$mode = getenv('CHAPCLICK_SMOKE_MODE') ?: 'active';

if ($mode === 'missing' || $mode === 'incompatible') {
    $expectedHooks = $mode === 'missing' ? 0 : 1;
    chapclick_test_check(did_action('chapclick/register') === $expectedHooks, 'Unexpected dependency registration hook count.');
    chapclick_test_check(did_action('chapclick/ready') === $expectedHooks, 'Unexpected dependency ready hook count.');
    ob_start();
    do_action('admin_notices');
    $notices = ob_get_clean();
    chapclick_test_check(str_contains($notices, 'install and activate a compatible ChapClick'), 'Missing consumer dependency notice.');
    echo "Missing or incompatible framework checks passed ($mode).\n";
    return;
}

$runtime = $GLOBALS['chapclick_test_ready_runtime'] ?? null;
chapclick_test_check($runtime instanceof \Chapclick\Contracts\Runtime, 'No runtime captured.');
chapclick_test_check($runtime === ($GLOBALS['chapclick_test_register_runtime'] ?? null), 'Runtime changed between hooks.');
chapclick_test_check(did_action('chapclick/register') === 1 && did_action('chapclick/ready') === 1, 'Lifecycle hooks not dispatched once.');
chapclick_test_check($runtime->supportsApi('1.0.0', '2.0.0'), 'API range mismatch.');
chapclick_test_check(! $runtime->supportsApi('2.0.0', '3.0.0'), 'Incompatible API accepted.');
foreach (['chapclick-demo-plugin', 'chapclick-demo-addon', 'chapclick-demo-theme'] as $module) {
    chapclick_test_check($runtime->hasModule($module), 'Missing consumer: ' . $module);
}
chapclick_test_check(($GLOBALS['chapclick_test_duplicate_rejected'] ?? false) === true, 'Duplicate registration was not rejected.');
try {
    $runtime->registerModule('too-late', \Chapclick\Admin\Page::make('settings'));
    throw new RuntimeException('Late registration unexpectedly accepted.');
} catch (\Chapclick\Contracts\RegistrationException $exception) {
    chapclick_test_check($exception->getMessage() === 'registration_closed', 'Unexpected late-registration error.');
}

require_once ABSPATH . 'wp-admin/includes/plugin.php';
global $menu, $submenu, $admin_page_hooks, $_registered_pages, $_parent_pages;
$menu = $menu ?? [];
$submenu = $submenu ?? [];
$admin_page_hooks = $admin_page_hooks ?? [];
$_registered_pages = $_registered_pages ?? [];
$_parent_pages = $_parent_pages ?? [];

do_action('admin_menu', '');
$slug = 'chapclick-' . hash('sha256', 'chapclick-demo-plugin:settings');
$hook = get_plugin_page_hookname($slug, '');
if ($mode === 'unauthorized') {
    chapclick_test_check(! current_user_can('manage_options'), 'Expected an unauthorized user.');
    chapclick_test_check(! has_action($hook), 'Unauthorized admin page callback registered.');
    echo "Unauthorized menu checks passed.\n";
    return;
}

chapclick_test_check(current_user_can('manage_options'), 'Expected an administrator.');
chapclick_test_check(has_action($hook) !== false, 'Owned admin page callback missing.');
ob_start();
do_action($hook);
$html = ob_get_clean();
chapclick_test_check(str_contains($html, 'data-chapclick-root'), 'Admin root missing.');
chapclick_test_check(str_contains($html, 'data-module="chapclick-demo-plugin"'), 'Incorrect admin page ownership.');

wp_set_current_user(0);
add_filter('wp_die_handler', static function () {
    return static function ($message, $title, $args) {
        throw new RuntimeException('denied:' . ($args['response'] ?? 0));
    };
});
try {
    do_action($hook);
    throw new RuntimeException('Unauthorized render unexpectedly succeeded.');
} catch (RuntimeException $exception) {
    chapclick_test_check($exception->getMessage() === 'denied:403', 'Render did not deny unauthorized access.');
}

echo "WordPress lifecycle, isolation, API, and admin checks passed.\n";
