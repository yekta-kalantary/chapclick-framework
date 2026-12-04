<?php

declare(strict_types=1);

namespace Chapclick\Update;

/** @internal Fixed first-party release contract. No remote URL is accepted as configuration. */
final readonly class ReleaseMetadata
{
    public const REPOSITORY = 'yekta-kalantary/chapclick-framework';
    public const SLUG = 'chapclick-framework';
    public const URI = 'https://github.com/' . self::REPOSITORY;
    public const MAX_PACKAGE = 8388608;

    private function __construct(
        public string $version,
        public string $commit,
        public string $php,
        public string $wordpress,
        public int $size,
        public string $sha256,
    ) {
    }

    /** An installed preview follows its release channel unless explicitly overridden. */
    public static function allowsPrerelease(string $installed, mixed $override, bool $configured): bool
    {
        if ($configured) {
            return $override === true;
        }
        return self::validVersion($installed) && str_contains($installed, '-');
    }

    public static function validVersion(mixed $version): bool
    {
        return is_string($version) && preg_match('/\A(?:0|[1-9][0-9]{0,5})\.(?:0|[1-9][0-9]{0,5})\.(?:0|[1-9][0-9]{0,5})(?:-(?:alpha|beta|rc)\.[1-9][0-9]{0,5})?\z/', $version) === 1;
    }

    /** @param array<string, mixed> $data */
    public static function parse(array $data, string $version, bool $prerelease): ?self
    {
        $asset = $data['asset'] ?? null;
        if (
            ! self::validVersion($version)
            || str_contains($version, '-') !== $prerelease
            || ($data['format'] ?? null) !== 1
            || ($data['slug'] ?? null) !== self::SLUG
            || ($data['version'] ?? null) !== $version
            || ($data['tag'] ?? null) !== 'v' . $version
            || ($data['channel'] ?? null) !== ($prerelease ? 'prerelease' : 'stable')
            || ! is_string($data['commit'] ?? null)
            || preg_match('/\A[a-f0-9]{40}\z/', $data['commit']) !== 1
            || ! self::validMinimum($data['requiresPhp'] ?? null)
            || ! self::validMinimum($data['requiresWordPress'] ?? null)
            || ! is_array($asset)
            || ($asset['name'] ?? null) !== self::SLUG . '-' . $version . '.zip'
            || ! is_int($asset['size'] ?? null)
            || $asset['size'] < 1
            || $asset['size'] > self::MAX_PACKAGE
            || ! is_string($asset['sha256'] ?? null)
            || preg_match('/\A[a-f0-9]{64}\z/', $asset['sha256']) !== 1
        ) {
            return null;
        }
        return new self($version, $data['commit'], $data['requiresPhp'], $data['requiresWordPress'], $asset['size'], $asset['sha256']);
    }

    private static function validMinimum(mixed $version): bool
    {
        return is_string($version) && preg_match('/\A[0-9]{1,3}\.[0-9]{1,3}(?:\.[0-9]{1,3})?\z/', $version) === 1;
    }

    public function compatible(string $installed, string $php, string $wordpress): bool
    {
        return version_compare($this->version, $installed, '>')
            && version_compare($php, $this->php, '>=')
            && version_compare($wordpress, $this->wordpress, '>=');
    }

    public function packageUrl(): string
    {
        return self::assetUrl($this->version, self::SLUG . '-' . $this->version . '.zip');
    }

    public static function assetUrl(string $version, string $name): string
    {
        return self::URI . '/releases/download/v' . $version . '/' . $name;
    }
}
