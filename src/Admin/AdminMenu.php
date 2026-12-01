<?php

declare(strict_types=1);

namespace Chapclick\Admin;

use Chapclick\Core\ModuleRegistry;
use Chapclick\Core\RegisteredPage;

/** @internal */
final class AdminMenu
{
    private bool $registered = false;

    public function __construct(
        private readonly ModuleRegistry $registry,
        private readonly AdminScreens $screens,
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
            echo '<div id="' . esc_attr($page->slug()) . '" data-chapclick-root="" data-module="'
                . esc_attr($page->module) . '" data-page="' . esc_attr($page->id) . '">';
            echo '<p>' . esc_html__('ChapClick foundation is active. The interactive interface is not available yet.', 'chapclick-framework') . '</p>';
            echo '</div></div>';
            return;
        }

        wp_die(esc_html__('You are not allowed to access this page.', 'chapclick-framework'), '', ['response' => 403]);
    }
}
