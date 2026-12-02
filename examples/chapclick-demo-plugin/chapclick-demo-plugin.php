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
            || ! $runtime->supportsApi('1.1.0', '2.0.0')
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
                    ->schema([
                        \Chapclick\Layouts\Section::make(__('General settings', 'chapclick-demo-plugin'))->schema([
                            \Chapclick\Layouts\Grid::make(2)->schema([
                                \Chapclick\Fields\TextInput::make('site_name')
                                    ->label(__('Site name', 'chapclick-demo-plugin'))
                                    ->required()->maxLength(120)->default('ChapClick'),
                                \Chapclick\Fields\Toggle::make('enabled')
                                    ->label(__('Enabled', 'chapclick-demo-plugin'))->default(true),
                            ]),
                            \Chapclick\Fields\Select::make('mode')
                                ->label(__('Mode', 'chapclick-demo-plugin'))
                                ->options([
                                    'basic' => __('Basic', 'chapclick-demo-plugin'),
                                    'advanced' => __('Advanced', 'chapclick-demo-plugin'),
                                ])->default('basic')->visibleWhen('enabled', true),
                            \Chapclick\Fields\Textarea::make('description')
                                ->label(__('Description', 'chapclick-demo-plugin'))
                                ->maxLength(300)->visibleWhen('mode', 'advanced'),
                        ]),
                    ])
            );
            $registered = true;
        } catch (\Chapclick\Contracts\RegistrationException $exception) {
            // Expected registration failures leave the dependent feature disabled.
        }
    });

    // Example business-logic feature flag. Older runtimes retain the settings UI,
    // but do not enable features that require the new read-only API.
    add_action('chapclick/ready', static function ($runtime) use (&$registered): void {
        if (
            ! $registered
            || ! $runtime instanceof \Chapclick\Contracts\SettingsRuntime
            || ! $runtime->supportsApi('1.2.0', '2.0.0')
        ) {
            return;
        }

        add_filter('chapclick-demo-plugin/enabled', static function (bool $enabled) use ($runtime): bool {
            try {
                return $runtime->settings('chapclick-demo-plugin', 'settings')->getBoolean('enabled');
            } catch (\Chapclick\Contracts\SettingsReadException $exception) {
                // Fail closed; do not expose storage details or silently enable features.
                return false;
            }
        });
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
