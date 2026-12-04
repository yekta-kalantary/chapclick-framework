<?php

use Chapclick\Contracts\MigrationRuntime;
use Chapclick\Contracts\MigrationException;

require_once __DIR__ . '/media-fixtures.php';

function cc_media_assert(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

$runtime = $GLOBALS['chapclick_reader_runtime'] ?? null;
cc_media_assert($runtime instanceof MigrationRuntime && $runtime->supportsApi('1.6.0', '2.0.0'), 'Media API missing.');
cc_media_assert(current_user_can('manage_options') && current_user_can('upload_files'), 'Expected disposable admin.');
$module = 'media-fields-fixture';
$key = 'chapclick_s_' . hash('sha256', $module . ':settings');
$route = '/chapclick/v1/modules/' . $module . '/pages/settings/settings';
$call = static function (string $method, ?array $values = null) use ($route): WP_REST_Response {
    $request = new WP_REST_Request($method, $route);
    if ($values !== null) {
        $request->set_header('Content-Type', 'application/json');
        $request->set_body(wp_json_encode(['schemaVersion' => 1, 'settingsVersion' => 2, 'values' => (object) $values]));
    }
    return rest_do_request($request);
};
$admin = get_current_user_id();
$ids = [];
$limited = 0;
$postId = 0;
cc_media_assert(get_option($key, null) === null, 'Expected empty fixture.');
try {
    $ids[] = $a = cc_media_fixture('ChapClick Test A', 'image/png');
    $ids[] = $b = cc_media_fixture('ChapClick Test B', 'image/png');
    $ids[] = $document = cc_media_fixture('ChapClick Test document', 'text/plain');
    $postId = wp_insert_post(['post_title' => 'Disposable nonattachment', 'post_status' => 'publish'], true);
    cc_media_assert(is_int($postId) && $postId > 0, 'Nonattachment fixture failed.');
    $initial = $runtime->settings($module, 'settings');
    cc_media_assert($initial->getAttachmentId('hero') === null && $initial->getAttachmentIds('gallery') === [], 'Initial references wrong.');
    cc_media_assert($call('GET')->get_status() === 200 && get_option($key, null) === null, 'GET wrote.');
    $valid = ['enabled' => true, 'hero' => $a, 'document' => $document, 'gallery' => [$b, $a], 'note' => 'Keep'];
    cc_media_assert($call('PUT', $valid)->get_status() === 200, 'Valid attachment selection failed.');
    $stored = get_option($key);
    $expected = $valid;
    ksort($expected, SORT_STRING);
    cc_media_assert($stored['values'] === $expected, 'Canonical ID storage failed.');
    cc_media_assert(! array_key_exists($key, wp_load_alloptions()), 'Media settings unexpectedly autoloaded.');
    $snapshot = $runtime->settings($module, 'settings');
    cc_media_assert($snapshot->getAttachmentId('hero') === $a && $snapshot->getAttachmentIds('gallery') === [$b, $a], 'Reader lost IDs/order.');
    foreach (['hero' => [$document, $postId, 2147483647, (string) $a, 0, ['id' => $a]], 'document' => [$a],
        'gallery' => [[$a,$a], [$a,$document], [(string) $a], (object) ['0' => $a], [[$a]]]] as $field => $badValues) {
        foreach ($badValues as $bad) {
            cc_media_assert($call('PUT', array_replace($valid, [$field => $bad]))->get_status() === 422, 'Invalid media accepted: ' . $field);
            cc_media_assert(get_option($key) === $stored, 'Rejected write changed storage.');
        }
    }
    $writes = 0;
    $listener = static function () use (&$writes): void { ++$writes; };
    add_action('update_option_' . $key, $listener);
    try {
        cc_media_assert($call('PUT', $valid)->get_status() === 200 && $writes === 0, 'No-op wrote.');
    } finally {
        remove_action('update_option_' . $key, $listener);
    }
    // A site administrator-equivalent page capability alone does not grant media changes.
    $limited = wp_insert_user(['user_login' => 'cc-media-limited-' . get_current_blog_id(), 'user_pass' => wp_generate_password(), 'role' => 'subscriber']);
    cc_media_assert(is_int($limited) && $limited > 0, 'Limited user failed.');
    $user = new WP_User($limited);
    $user->add_cap('manage_options');
    wp_set_current_user($limited);
    cc_media_assert(current_user_can('manage_options') && ! current_user_can('upload_files'), 'Expected no media capability.');
    cc_media_assert($call('PUT', array_replace($valid, ['hero' => null]))->get_status() === 422, 'Unauthorized media clear accepted.');
    cc_media_assert(get_option($key) === $stored, 'Unauthorized clear wrote.');
    cc_media_assert($call('PUT', array_replace($valid, ['note' => 'Limited edit']))->get_status() === 200, 'Unchanged references blocked ordinary edit.');
    $user->add_cap('upload_files');
    $user->add_cap('edit_posts');
    wp_set_current_user(0);
    wp_set_current_user($limited);
    cc_media_assert(current_user_can('upload_files') && ! current_user_can('edit_post', $b), 'Expected no attachment edit permission.');
    cc_media_assert($call('PUT', array_replace($valid, ['hero' => $b]))->get_status() === 422, 'Unauthorized attachment accepted.');
    wp_set_current_user($admin);
    cc_media_assert($call('PUT', array_replace($valid, ['enabled' => false, 'gallery' => ['forged']]))->get_status() === 200, 'Hidden reference save failed.');
    cc_media_assert($runtime->settings($module, 'settings')->getAttachmentIds('gallery') === [$b,$a], 'Hidden gallery changed.');
    // Deletion outside the framework must not lock users out of the settings page.
    wp_delete_attachment($a, true);
    cc_media_assert($call('GET')->get_status() === 200 && $runtime->settings($module, 'settings')->getAttachmentId('hero') === $a, 'Stale ID blocked read.');
    cc_media_assert($call('PUT', ['enabled' => true, 'hero' => null, 'document' => $document, 'gallery' => [$b], 'note' => 'Recovered'])->get_status() === 200, 'Stale reference recovery failed.');
    cc_media_assert(get_post($b) !== null && get_post($document) !== null, 'Unlink unexpectedly deleted media.');
    $old = ['settingsVersion' => 1, 'values' => ['legacy_id' => $b]];
    update_option($key, $old, false);
    cc_media_assert($runtime->migrate($module, 'settings')->status === 'planned' && get_option($key) === $old, 'Migration dry run wrote.');
    cc_media_assert($runtime->migrate($module, 'settings', false)->status === 'migrated', 'Attachment migration failed.');
    cc_media_assert($runtime->settings($module, 'settings')->getAttachmentId('hero') === $b, 'Migrated ID missing.');
    $old['values']['legacy_id'] = $document;
    update_option($key, $old, false);
    try {
        $runtime->migrate($module, 'settings', false);
        throw new RuntimeException('Invalid migration accepted.');
    } catch (MigrationException $e) {
        cc_media_assert(get_option($key) === $old, 'Invalid migration wrote.');
    }
    if (is_multisite()) {
        $other = get_current_blog_id() === 1 ? 2 : 1;
        switch_to_blog($other);
        try {
            cc_media_assert($call('GET')->get_status() === 404 || $call('GET')->get_status() === 403, 'Cross-site REST unexpectedly available.');
        } finally {
            restore_current_blog();
        }
    }
} finally {
    wp_set_current_user($admin);
    delete_option($key);
    foreach ($ids as $id) {
        if (get_post($id)) {
            wp_delete_attachment($id, true);
        }
    }
    if (is_int($postId) && $postId > 0) {
        wp_delete_post($postId, true);
    }
    // The test user is unique to this disposable site. No production user is touched.
    if (is_int($limited) && $limited > 0) {
        require_once ABSPATH . 'wp-admin/includes/user.php';
        wp_delete_user($limited);
    }
}
echo "Media fields: real attachment/MIME/capability checks, typed IDs, order, hidden values, stale recovery, no-delete and explicit migration verified.\n";
