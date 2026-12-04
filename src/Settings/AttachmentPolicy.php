<?php

declare(strict_types=1);

namespace Chapclick\Settings;

use Chapclick\Schema\MediaRules;

/** @internal Authorizes a reference change, never modifies or downloads an attachment. */
final class AttachmentPolicy
{
    /** @param list<string> $mimes @param list<int> $ids */
    public function permits(array $mimes, array $ids): bool
    {
        $site = get_current_blog_id();
        if (! current_user_can('upload_files') || get_current_blog_id() !== $site) {
            return false;
        }
        foreach ($ids as $id) {
            if (! MediaRules::id($id)) {
                return false;
            }
            $post = get_post($id);
            if (
                get_current_blog_id() !== $site
                || ! $post instanceof \WP_Post
                || $post->post_type !== 'attachment'
                || ! in_array($post->post_status, ['inherit', 'publish', 'private'], true)
                || ! in_array($post->post_mime_type, $mimes, true)
                || ! current_user_can('edit_post', $id)
                || ! current_user_can('read_post', $id)
                || get_current_blog_id() !== $site
            ) {
                return false;
            }
        }
        return get_current_blog_id() === $site;
    }
}
