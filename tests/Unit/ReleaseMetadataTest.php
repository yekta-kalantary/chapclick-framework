<?php

declare(strict_types=1);

namespace Chapclick\Tests\Unit;

use Chapclick\Update\ReleaseClient;
use Chapclick\Update\ReleaseMetadata;
use PHPUnit\Framework\TestCase;

final class ReleaseMetadataTest extends TestCase
{
    /** @return array<string, mixed> */
    private function metadata(string $version = '0.2.0'): array
    {
        return [
            'format' => 1, 'slug' => ReleaseMetadata::SLUG, 'version' => $version, 'tag' => 'v' . $version,
            'channel' => str_contains($version, '-') ? 'prerelease' : 'stable',
            'commit' => str_repeat('a', 40), 'requiresPhp' => '8.3', 'requiresWordPress' => '6.9',
            'asset' => ['name' => 'chapclick-framework-' . $version . '.zip', 'size' => 100, 'sha256' => str_repeat('b', 64)],
        ];
    }

    /** @return array<string, mixed> */
    private function envelope(string $version = '0.2.0'): array
    {
        $metadata = $this->metadata($version);
        $assets = [];
        foreach (['update.json' => [10, str_repeat('c', 64)], $metadata['asset']['name'] => [100, str_repeat('b', 64)]] as $name => [$size, $digest]) {
            $assets[] = ['name' => $name, 'size' => $size, 'digest' => 'sha256:' . $digest, 'state' => 'uploaded',
                'browser_download_url' => ReleaseMetadata::assetUrl($version, $name)];
        }
        return [
            'release' => ['draft' => false, 'prerelease' => str_contains($version, '-'), 'tag_name' => 'v' . $version, 'assets' => $assets],
            'metadata' => $metadata, 'metadataSize' => 10, 'metadataDigest' => str_repeat('c', 64),
        ];
    }

    public function testStableAndCompatibility(): void
    {
        $release = ReleaseClient::resolve($this->envelope(), false);
        self::assertNotNull($release);
        self::assertTrue($release->compatible('0.2.0-alpha.4', '8.3.0', '6.9'));
        self::assertFalse($release->compatible('0.2.0', '8.3.0', '6.9'));
        self::assertFalse($release->compatible('0.3.0', '8.3.0', '6.9'));
        self::assertFalse($release->compatible('0.1.0', '8.2.0', '6.9'));
        self::assertFalse($release->compatible('0.1.0', '8.3.0', '6.8'));
    }

    public function testInstalledChannelAndExplicitOverrides(): void
    {
        foreach (['0.2.0-alpha.8', '0.2.0-beta.2', '0.2.0-rc.1'] as $version) {
            self::assertTrue(ReleaseMetadata::allowsPrerelease($version, null, false));
            self::assertFalse(ReleaseMetadata::allowsPrerelease($version, false, true));
        }
        foreach (['0.2.0', 'invalid', ''] as $version) {
            self::assertFalse(ReleaseMetadata::allowsPrerelease($version, null, false));
        }
        self::assertTrue(ReleaseMetadata::allowsPrerelease('0.2.0', true, true));
        self::assertFalse(ReleaseMetadata::allowsPrerelease('0.2.0-alpha.8', 'true', true));
        self::assertFalse(ReleaseMetadata::allowsPrerelease('0.2.0-alpha.8', null, true));
    }

    public function testStableResolutionRejectsPrereleases(): void
    {
        $data = $this->envelope('0.2.0-alpha.5');
        self::assertNull(ReleaseClient::resolve($data, false));
        self::assertNotNull(ReleaseClient::resolve($data, true));
        $data['release']['draft'] = true;
        self::assertNull(ReleaseClient::resolve($data, true));
    }

    public function testRejectMalformedVersionAndMetadata(): void
    {
        foreach (['v0.2.0', '0.2', '00.2.0', '0.2.0+build', '0.2.0/../x', '0.2.0-alpha.0', 2, null] as $version) {
            self::assertFalse(ReleaseMetadata::validVersion($version));
        }
        foreach (['format' => '1', 'slug' => 'other', 'commit' => 'main', 'requiresPhp' => 'unknown', 'channel' => 'prerelease'] as $key => $value) {
            $data = $this->envelope();
            $data['metadata'][$key] = $value;
            self::assertNull(ReleaseClient::resolve($data, false));
        }
    }

    public function testRejectWrongAssetOrDuplicate(): void
    {
        foreach (['size' => 101, 'digest' => 'sha256:' . str_repeat('d', 64), 'state' => 'new',
            'browser_download_url' => 'https://other.invalid/file.zip'] as $key => $value) {
            $data = $this->envelope();
            $data['release']['assets'][1][$key] = $value;
            self::assertNull(ReleaseClient::resolve($data, false));
        }
        $data = $this->envelope();
        $data['release']['assets'][] = $data['release']['assets'][1];
        self::assertNull(ReleaseClient::resolve($data, false));
        $data = $this->envelope();
        unset($data['release']['assets'][0]);
        self::assertNull(ReleaseClient::resolve($data, false));
    }
}
