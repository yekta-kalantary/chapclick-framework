<?php

declare(strict_types=1);

namespace Chapclick\Update;

/** @internal Public GitHub API and update.json agreement. */
final readonly class ReleaseClient
{
    public function __construct(private GitHubTransport $http)
    {
    }

    /** @return array<string, mixed>|null */
    public function fetch(bool $prerelease): ?array
    {
        $base = 'https://api.github.com/repos/' . ReleaseMetadata::REPOSITORY . '/releases';
        $body = $this->http->get($base . ($prerelease ? '?per_page=20' : '/latest'), 1048576, true);
        $decoded = $body === null ? null : json_decode($body, true, 32);
        if (! is_array($decoded)) {
            return null;
        }
        $releases = $prerelease ? $decoded : [$decoded];
        $chosen = null;
        $version = '0.0.0';
        foreach ($releases as $release) {
            if (
                ! is_array($release) || ($release['draft'] ?? null) !== false || ! is_bool($release['prerelease'] ?? null)
                || (! $prerelease && $release['prerelease'])
                || ! is_string($release['tag_name'] ?? null) || ! str_starts_with($release['tag_name'], 'v')
            ) {
                continue;
            }
            $candidate = substr($release['tag_name'], 1);
            if (! ReleaseMetadata::validVersion($candidate) || str_contains($candidate, '-') !== $release['prerelease']) {
                continue;
            }
            if ($chosen === null || version_compare($candidate, $version, '>')) {
                $chosen = $release;
                $version = $candidate;
            }
        }
        if ($chosen === null) {
            return null;
        }
        $body = $this->http->get(ReleaseMetadata::assetUrl($version, 'update.json'), 16384);
        if ($body === null) {
            return null;
        }
        $metadata = json_decode($body, true, 16);
        if (! is_array($metadata)) {
            return null;
        }
        $result = ['release' => $chosen, 'metadata' => $metadata, 'metadataDigest' => hash('sha256', $body), 'metadataSize' => strlen($body)];
        return self::resolve($result, $prerelease) === null ? null : $result;
    }

    public static function resolve(mixed $result, bool $prerelease): ?ReleaseMetadata
    {
        if (! is_array($result) || ! is_array($result['release'] ?? null) || ! is_array($result['metadata'] ?? null)) {
            return null;
        }
        $release = $result['release'];
        if (
            ($release['draft'] ?? null) !== false || ! is_bool($release['prerelease'] ?? null)
            || (! $prerelease && $release['prerelease'])
            || ! is_string($release['tag_name'] ?? null) || ! str_starts_with($release['tag_name'], 'v')
            || ! is_array($release['assets'] ?? null)
        ) {
            return null;
        }
        $version = substr($release['tag_name'], 1);
        $metadata = ReleaseMetadata::parse($result['metadata'], $version, $release['prerelease']);
        if ($metadata === null) {
            return null;
        }
        $expected = [
            'update.json' => [$result['metadataSize'] ?? null, $result['metadataDigest'] ?? null],
            ReleaseMetadata::SLUG . '-' . $version . '.zip' => [$metadata->size, $metadata->sha256],
        ];
        foreach ($release['assets'] as $asset) {
            if (! is_array($asset) || ! is_string($asset['name'] ?? null)) {
                return null;
            }
            $name = $asset['name'];
            if (! array_key_exists($name, $expected)) {
                // Refuse duplicate required asset identities, not arbitrary supplemental reports.
                if (in_array($name, ['update.json', ReleaseMetadata::SLUG . '-' . $version . '.zip'], true)) {
                    return null;
                }
                continue;
            }
            [$size, $digest] = $expected[$name];
            if (
                ! is_int($size) || $size < 1 || ! is_string($digest) || preg_match('/\A[a-f0-9]{64}\z/', $digest) !== 1
                || ($asset['state'] ?? null) !== 'uploaded'
                || ($asset['size'] ?? null) !== $size
                || ($asset['digest'] ?? null) !== 'sha256:' . $digest
                || ($asset['browser_download_url'] ?? null) !== ReleaseMetadata::assetUrl($version, $name)
            ) {
                return null;
            }
            unset($expected[$name]);
        }
        return $expected === [] ? $metadata : null;
    }
}
