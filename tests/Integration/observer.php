<?php

// Test-only mu-plugin; never included in the production archive.
if (! defined('ABSPATH')) {
    exit;
}

add_action('chapclick/register', static function ($runtime): void {
    $GLOBALS['chapclick_test_register_runtime'] = $runtime;
}, 1);

add_action('chapclick/register', static function ($runtime): void {
    try {
        $runtime->registerModule(
            'chapclick-demo-plugin',
            \Chapclick\Admin\Page::make('duplicate')
                ->title('Duplicate')
                ->capability('manage_options')
                ->settingsVersion(1)
        );
        $GLOBALS['chapclick_test_duplicate_rejected'] = false;
    } catch (\Chapclick\Contracts\RegistrationException $exception) {
        $GLOBALS['chapclick_test_duplicate_rejected'] = $exception->getMessage() === 'duplicate_module';
    }
}, 99);

add_action('chapclick/ready', static function ($runtime): void {
    $GLOBALS['chapclick_test_ready_runtime'] = $runtime;
});
