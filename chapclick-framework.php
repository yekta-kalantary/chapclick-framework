<?php

/**
 * Plugin Name: ChapClick WordPress Development Framework
 * Description: Shared development runtime for WordPress plugins and themes.
 * Version: 0.2.0-alpha.10
 * Requires at least: 6.9
 * Requires PHP: 8.3
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Update URI: https://github.com/yekta-kalantary/chapclick-framework
 * Text Domain: chapclick-framework
 */

if (! defined('ABSPATH')) {
    exit;
}

// Keep this entry point parseable on unsupported PHP versions.
(static function () {
    $error = null;
    if (version_compare(PHP_VERSION, '8.3', '<')) {
        $error = 'php';
    } elseif (version_compare((string) (isset($GLOBALS['wp_version']) ? $GLOBALS['wp_version'] : '0'), '6.9', '<')) {
        $error = 'wordpress';
    } elseif (! is_file(__DIR__ . '/vendor/autoload.php') || ! is_readable(__DIR__ . '/vendor/autoload.php')) {
        $error = 'autoload';
    }

    if ($error === null) {
        // A missing or incomplete production build must fail closed.
        $autoloadReady = false;
        try {
            require_once __DIR__ . '/vendor/autoload.php';
            $autoloadReady = class_exists(\Chapclick\Bootstrap\Lifecycle::class);
        } catch (\Throwable $exception) {
            // Do not leak vendor paths or exception details in the admin notice.
        }

        if ($autoloadReady) {
            \Chapclick\Bootstrap\Lifecycle::attach();
            (new \Chapclick\Update\WordPressUpdater(__FILE__))->attach();
            return;
        }

        $error = 'autoload';
    }

    $notice = static function () use ($error) {
        if (! current_user_can('activate_plugins')) {
            return;
        }

        switch ($error) {
            case 'php':
                $message = __('ChapClick requires PHP 8.3 or later.', 'chapclick-framework');
                break;
            case 'wordpress':
                $message = __('ChapClick requires WordPress 6.9 or later.', 'chapclick-framework');
                break;
            default:
                $message = __('ChapClick is missing its production autoloader. Install a complete build of the plugin.', 'chapclick-framework');
        }

        echo '<div class="notice notice-error"><p>' . esc_html($message) . '</p></div>';
    };

    add_action('admin_notices', $notice);
    add_action('network_admin_notices', $notice);
})();
