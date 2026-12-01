<?php

declare(strict_types=1);

// Execute the real entry point without WordPress, using only minimal test doubles.
define('ABSPATH', __DIR__);
$GLOBALS['wp_version'] = '6.8';
$GLOBALS['test_hooks'] = [];

function add_action($hook, $callback, $priority = 10, $acceptedArgs = 1): void
{
    $GLOBALS['test_hooks'][$hook][] = $callback;
}

function current_user_can($capability): bool
{
    return $capability === 'activate_plugins';
}

function __($message, $domain): string
{
    return $message;
}

function esc_html($message): string
{
    return htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
}

function check(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

$source = dirname(__DIR__, 2) . '/chapclick-framework.php';
$temporary = sys_get_temp_dir() . '/chapclick-guard-' . bin2hex(random_bytes(8));
mkdir($temporary, 0700);
copy($source, $temporary . '/chapclick-framework.php');

try {
    require $temporary . '/chapclick-framework.php';
    check(! isset($GLOBALS['test_hooks']['init']), 'Unsupported WordPress must not boot.');
    ob_start();
    ($GLOBALS['test_hooks']['admin_notices'][0])();
    $notice = ob_get_clean();
    $expected = PHP_VERSION_ID < 80300 ? 'requires PHP 8.3' : 'requires WordPress 6.9';
    check(str_contains($notice, $expected), 'Incorrect environment diagnostic.');

    if (PHP_VERSION_ID >= 80300) {
        $GLOBALS['wp_version'] = '6.9';
        $GLOBALS['test_hooks'] = [];
        require $temporary . '/chapclick-framework.php';
        check(! isset($GLOBALS['test_hooks']['init']), 'Missing vendor must not boot.');
        ob_start();
        ($GLOBALS['test_hooks']['admin_notices'][0])();
        check(str_contains(ob_get_clean(), 'missing its production autoloader'), 'Missing vendor diagnostic.');
    }
    echo "Entry guard checks passed.\n";
} finally {
    unlink($temporary . '/chapclick-framework.php');
    rmdir($temporary);
}
