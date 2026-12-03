<?php

if (! defined('WP_CLI') || ! WP_CLI || getenv('CHAPCLICK_LIVE_DISPOSABLE') !== '1') {
    throw new RuntimeException('Live fixture is restricted to the disposable CLI harness.');
}
WP_CLI::add_hook('after_wp_load', static function () {
    require __DIR__ . '/live-update.php';
});
