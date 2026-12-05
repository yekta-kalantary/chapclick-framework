<?php

// Only invoked on the disposable WordPress CI site.
function cc_media_fixture(string $title, string $mime): int
{
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a0WQAAAAASUVORK5CYII=', true);
    $upload = wp_upload_bits($title . ($mime === 'image/png' ? '.png' : '.txt'), null, $mime === 'image/png' ? $png : 'Disposable media fixture.');
    if ($upload['error'] !== false) {
        throw new RuntimeException('Fixture upload failed.');
    }
    $id = wp_insert_attachment(['post_title' => $title, 'post_mime_type' => $mime, 'post_status' => 'inherit'], $upload['file'], 0, true);
    if (is_wp_error($id) || ! $id) {
        throw new RuntimeException('Fixture attachment failed.');
    }
    return $id;
}

if (getenv('CHAPCLICK_MEDIA_BROWSER') === '1') {
    cc_media_fixture('ChapClick Browser Image A', 'image/png');
    cc_media_fixture('ChapClick Browser Image B', 'image/png');
    cc_media_fixture('ChapClick Browser Document', 'text/plain');
}
