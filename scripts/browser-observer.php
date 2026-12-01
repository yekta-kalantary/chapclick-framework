<?php

// Test-only mu-plugin. Ensure WordPress's React is already present on owned screens.
if (! defined('ABSPATH')) {
    exit;
}
add_action('admin_enqueue_scripts', static function ($hookSuffix): void {
    if (str_starts_with($hookSuffix, 'toplevel_page_chapclick-')) {
        wp_enqueue_script('wp-element');
        wp_add_inline_script('wp-element', 'window.chapclickWpReactBefore = window.React;', 'after');
    }
});
