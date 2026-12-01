<?php

// Test-only mu-plugin; never included in the production archive.
if (! defined('ABSPATH')) {
    exit;
}

// Simulate a future incompatible framework while the real plugin is skipped.
if (getenv('CHAPCLICK_SMOKE_MODE') === 'incompatible') {
    require_once WP_PLUGIN_DIR . '/chapclick-framework/src/Contracts/PageDefinition.php';
    require_once WP_PLUGIN_DIR . '/chapclick-framework/src/Contracts/Runtime.php';

    add_action('init', static function (): void {
        $runtime = new class implements \Chapclick\Contracts\Runtime {
            public function apiVersion(): string
            {
                return '2.0.0';
            }

            public function supportsApi(string $minInclusive, string $maxExclusive): bool
            {
                return version_compare($this->apiVersion(), $minInclusive, '>=')
                    && version_compare($this->apiVersion(), $maxExclusive, '<');
            }

            public function registerModule(string $id, \Chapclick\Contracts\PageDefinition ...$pages): void
            {
                throw new RuntimeException('Consumer attempted to register against incompatible API.');
            }

            public function hasModule(string $id): bool
            {
                return false;
            }
        };

        do_action('chapclick/register', $runtime);
        do_action('chapclick/ready', $runtime);
    }, 10);
    return;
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
