<?php

/**
 * Plugin Name: ChapClick Demo Plugin
 * Version: 0.1.0
 * Requires at least: 6.9
 * Requires PHP: 8.3
 * Requires Plugins: chapclick-framework
 * License: GPL-2.0-or-later
 * Text Domain: chapclick-demo-plugin
 */

if (! defined('ABSPATH')) {
    exit;
}

// Keep this consumer independent of framework autoload and load order.
(static function (): void {
    $registered = false;

    add_action('chapclick/register', static function ($runtime) use (&$registered): void {
        if (
            ! $runtime instanceof \Chapclick\Contracts\Runtime
            || ! is_callable([$runtime, 'supportsApi'])
            || ! $runtime->supportsApi('1.0.0', '2.0.0')
        ) {
            return;
        }

        try {
            $runtime->registerModule(
                'chapclick-demo-plugin',
                \Chapclick\Admin\Page::make('settings')
                    ->title(__('Demo Plugin', 'chapclick-demo-plugin'))
                    ->capability('manage_options')
                    ->settingsVersion(1)
                    ->schema([])
            );
            $registered = true;
        } catch (\Chapclick\Contracts\RegistrationException $exception) {
            // Expected registration failures leave the dependent feature disabled.
        }
    });

    add_action('admin_notices', static function () use (&$registered): void {
        if ($registered && did_action('chapclick/ready')) {
            return;
        }
        if (! current_user_can('manage_options')) {
            return;
        }

        echo '<div class="notice notice-warning"><p>'
            . esc_html__('Demo Plugin: install and activate a compatible ChapClick framework build.', 'chapclick-demo-plugin')
            . '</p></div>';
    });
})();
