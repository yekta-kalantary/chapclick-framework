<?php

declare(strict_types=1);

namespace Chapclick\Bootstrap;

use Chapclick\Admin\AdminMenu;
use Chapclick\Admin\AdminScreens;
use Chapclick\Assets\AdminAssets;
use Chapclick\Assets\Manifest;
use Chapclick\Core\FrameworkRuntime;
use Chapclick\Core\ModuleRegistry;
use Chapclick\Core\RegisteredPage;
use Chapclick\Rest\SettingsController;
use Chapclick\Settings\CanonicalSettingsReader;
use Chapclick\Settings\MigrationService;
use Chapclick\Settings\RegistrySettingsReader;
use Chapclick\Settings\SettingsService;
use Chapclick\Settings\ValueValidator;
use Chapclick\Settings\AttachmentPolicy;
use Chapclick\Storage\OptionStore;

/** @internal Explicit composition root. */
final class Lifecycle
{
    private static bool $attached = false;
    private ?ModuleRegistry $registry = null;
    private ?FrameworkRuntime $runtime = null;
    private bool $registrationDispatched = false;
    private bool $registrationComplete = false;
    private bool $ready = false;

    public static function attach(): void
    {
        if (self::$attached) {
            return;
        }
        self::$attached = true;
        $lifecycle = new self();
        add_action('init', [$lifecycle, 'boot'], 5);
        add_action('init', [$lifecycle, 'collect'], 10);
        add_action('init', [$lifecycle, 'freeze'], 20);
    }

    public function boot(): void
    {
        if ($this->runtime !== null) {
            return;
        }
        // switch_to_blog() does not load the target site's active consumers.
        $siteId = get_current_blog_id();
        $scope = static fn (): bool => get_current_blog_id() === $siteId;
        $this->registry = new ModuleRegistry($scope);
        $store = new OptionStore();
        $validator = new ValueValidator(static fn (string $value, bool $multiline): string => $multiline
            ? sanitize_textarea_field($value)
            : sanitize_text_field($value), (new AttachmentPolicy())->permits(...));
        $reader = new CanonicalSettingsReader($store, $validator);
        $authorize = static fn (RegisteredPage $page): bool => $scope() && is_user_logged_in() && current_user_can($page->capability);
        $this->runtime = new FrameworkRuntime(
            $this->registry,
            new RegistrySettingsReader($this->registry, $reader),
            new MigrationService($this->registry, $store, $validator, $authorize)
        );

        $screens = new AdminScreens();
        $directory = dirname(__DIR__, 2);
        $assets = new AdminAssets(
            $screens,
            new Manifest($directory . '/dist'),
            $directory . '/chapclick-framework.php',
            $scope
        );
        $settings = new SettingsService(
            $store,
            $validator,
            $authorize,
            $reader
        );
        $controller = new SettingsController($this->registry, $settings);
        add_action('rest_api_init', [$controller, 'register']);
        add_filter('rest_post_dispatch', [$controller, 'noStore'], 10, 3);

        $menu = new AdminMenu($this->registry, $screens, $assets);
        add_action('admin_menu', [$menu, 'register']);
        add_action('admin_enqueue_scripts', [$assets, 'enqueue']);
    }

    public function collect(): void
    {
        if ($this->registrationDispatched || $this->runtime === null || $this->registry === null) {
            return;
        }
        $this->registrationDispatched = true;
        $this->registry->open();
        try {
            do_action('chapclick/register', $this->runtime);
            $this->registrationComplete = true;
        } finally {
            $this->registry->close();
        }
    }

    public function freeze(): void
    {
        if ($this->ready || ! $this->registrationComplete || $this->registry === null || $this->runtime === null) {
            return;
        }
        $this->registry->freeze();
        $this->ready = true;
        do_action('chapclick/ready', $this->runtime);
    }
}
