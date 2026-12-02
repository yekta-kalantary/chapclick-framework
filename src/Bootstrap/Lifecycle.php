<?php

declare(strict_types=1);

namespace Chapclick\Bootstrap;

use Chapclick\Admin\AdminMenu;
use Chapclick\Admin\AdminScreens;
use Chapclick\Assets\AdminAssets;
use Chapclick\Assets\Manifest;
use Chapclick\Core\FrameworkRuntime;
use Chapclick\Core\ModuleRegistry;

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
        $this->registry = new ModuleRegistry();
        $this->runtime = new FrameworkRuntime($this->registry);

        $screens = new AdminScreens();
        $directory = dirname(__DIR__, 2);
        $assets = new AdminAssets(
            $screens,
            new Manifest($directory . '/dist'),
            $directory . '/chapclick-framework.php'
        );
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
