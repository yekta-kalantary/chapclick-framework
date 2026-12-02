<?php

declare(strict_types=1);

namespace Chapclick\Admin;

use Chapclick\Assets\AdminAssets;
use Chapclick\Core\ModuleRegistry;
use Chapclick\Core\RegisteredPage;

/** @internal */
final class AdminMenu
{
    private bool $registered = false;

    public function __construct(
        private readonly ModuleRegistry $registry,
        private readonly AdminScreens $screens,
        private readonly AdminAssets $assets,
    ) {
    }

    public function register(): void
    {
        if ($this->registered || ! $this->registry->isFrozen() || is_network_admin()) {
            return;
        }
        $this->registered = true;

        foreach ($this->registry->pages() as $page) {
            if (! current_user_can($page->capability)) {
                continue;
            }

            $hook = add_menu_page(
                esc_html($page->title),
                esc_html($page->title),
                $page->capability,
                $page->slug(),
                fn () => $this->render($page),
            );
            $this->screens->remember($hook, $page);
        }
    }

    public function render(RegisteredPage $page): void
    {
        if (current_user_can($page->capability) && ! is_network_admin()) {
            echo '<div class="wrap"><h1>' . esc_html($page->title) . '</h1>';
            $direction = is_rtl() ? 'rtl' : 'ltr';
            $bootstrap = wp_json_encode([
                'version' => 1,
                'schema' => $page->schema(),
                'module' => $page->module,
                'page' => $page->id,
                'title' => $page->title,
                'locale' => get_user_locale(),
                'dir' => $direction,
                'messages' => [
                    'status' => __('Runtime ready', 'chapclick-framework'),
                    'description' => __('This page uses the shared ChapClick admin interface.', 'chapclick-framework'),
                    'module' => __('Module', 'chapclick-framework'),
                    'page' => __('Page', 'chapclick-framework'),
                    'openDialog' => __('Runtime details', 'chapclick-framework'),
                    'dialogTitle' => __('About this runtime', 'chapclick-framework'),
                    'dialogDescription' => __('Settings are not saved yet. This preview verifies the shared UI engine.', 'chapclick-framework'),
                    'close' => __('Close', 'chapclick-framework'),
                    'error' => __('The ChapClick interface could not be loaded.', 'chapclick-framework'),
                    'preview' => __('Form preview — changes are not saved.', 'chapclick-framework'),
                    'reset' => __('Reset preview', 'chapclick-framework'),
                    'required' => __('This field is required.', 'chapclick-framework'),
                    'length' => __('The value is too long.', 'chapclick-framework'),
                    'choose' => __('Choose an option', 'chapclick-framework'),
                ],
            ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
            echo '<div id="' . esc_attr($page->slug()) . '" data-chapclick-root="" data-module="'
                . esc_attr($page->module) . '" data-page="' . esc_attr($page->id) . '" dir="'
                . esc_attr($direction) . '">';
            if ($bootstrap !== false && $this->assets->available()) {
                echo '<div data-chapclick-app="" data-chapclick-bootstrap="' . esc_attr($bootstrap) . '">';
                echo '<p>' . esc_html__('Loading ChapClick. JavaScript is required.', 'chapclick-framework') . '</p></div>';
                echo '<div data-chapclick-portals=""></div>';
            } else {
                echo '<p role="status">' . esc_html__('ChapClick admin assets are unavailable. Install a complete build of the plugin.', 'chapclick-framework') . '</p>';
            }
            echo '</div></div>';
            return;
        }

        wp_die(esc_html__('You are not allowed to access this page.', 'chapclick-framework'), '', ['response' => 403]);
    }
}
