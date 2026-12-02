<?php

// Test-only mu-plugin. Safe on older/missing frameworks.
add_action('chapclick/register', static function ($runtime): void {
    if (! $runtime instanceof \Chapclick\Contracts\SettingsRuntime) {
        return;
    }
    try {
        $runtime->settings('chapclick-demo-plugin', 'settings');
        $GLOBALS['chapclick_reader_early'] = 'unexpected_success';
    } catch (\Chapclick\Contracts\SettingsReadException $exception) {
        $GLOBALS['chapclick_reader_early'] = $exception->reason;
    }
}, 1);

add_action('chapclick/ready', static function ($runtime): void {
    $GLOBALS['chapclick_reader_runtime'] = $runtime;
});
