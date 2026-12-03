<?php

// Explicit --require fixture for disposable WP-CLI integration only.
// This file does not ship in production ZIPs and cannot run in an HTTP request.
if (! defined('WP_CLI') || ! WP_CLI || ! in_array(getenv('CHAPCLICK_NATIVE_ACTION'), ['cli', 'cron-off', 'cron-on'], true)) {
    throw new RuntimeException('Native CLI fixture requires the disposable WP-CLI harness.');
}
WP_CLI::add_hook('after_wp_load', static function () {
    require __DIR__ . '/native-upgrade.php';
});
