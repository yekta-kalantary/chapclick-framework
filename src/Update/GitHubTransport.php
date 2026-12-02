<?php

declare(strict_types=1);

namespace Chapclick\Update;

/** @internal Bounded, unauthenticated HTTPS reads with explicit redirect host policy. */
final class GitHubTransport
{
    public static function allowed(string $url, bool $api): bool
    {
        $parts = wp_parse_url($url);
        if (
            ! is_array($parts) || ($parts['scheme'] ?? '') !== 'https'
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['port']) || isset($parts['fragment'])
        ) {
            return false;
        }
        $host = $parts['host'] ?? '';
        if ($api) {
            return $host === 'api.github.com' && str_starts_with($parts['path'] ?? '', '/repos/' . ReleaseMetadata::REPOSITORY . '/releases');
        }
        if ($host === 'github.com') {
            return str_starts_with($parts['path'] ?? '', '/' . ReleaseMetadata::REPOSITORY . '/releases/download/');
        }
        return in_array($host, ['release-assets.githubusercontent.com', 'objects.githubusercontent.com'], true);
    }

    public function get(string $url, int $limit, bool $api = false): ?string
    {
        // Do not forward credentials or accept a repository/URL from release metadata.
        for ($hop = 0; $hop <= 3; ++$hop) {
            if (! self::allowed($url, $api)) {
                return null;
            }
            $response = wp_safe_remote_get($url, [
                'timeout' => 10,
                'redirection' => 0,
                'sslverify' => true,
                'limit_response_size' => $limit + 1,
                'headers' => $api ? [
                    'Accept' => 'application/vnd.github+json',
                    'X-GitHub-Api-Version' => '2022-11-28',
                ] : [],
                'user-agent' => 'ChapClick-Framework-Updater',
            ]);
            if (is_wp_error($response)) {
                return null;
            }
            $status = (int) wp_remote_retrieve_response_code($response);
            if (! $api && in_array($status, [301, 302, 303, 307, 308], true)) {
                $next = wp_remote_retrieve_header($response, 'location');
                if (! is_string($next) || strlen($next) > 8192) {
                    return null;
                }
                $url = $next;
                continue;
            }
            $body = wp_remote_retrieve_body($response);
            return $status === 200 && strlen($body) <= $limit ? $body : null;
        }
        return null;
    }
}
