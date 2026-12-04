<?php

declare(strict_types=1);

namespace Chapclick\Update;

use WP_Error;

/** @internal WordPress owns update authorization, scheduling, installation and rollback. */
final readonly class WordPressUpdater
{
    private string $plugin;
    private GitHubTransport $http;
    private ReleaseClient $client;

    public function __construct(string $entry)
    {
        $this->plugin = plugin_basename($entry);
        $this->http = new GitHubTransport();
        $this->client = new ReleaseClient($this->http);
    }

    public function attach(): void
    {
        // A renamed directory cannot be safely replaced by the canonical ZIP root.
        if ($this->plugin !== ReleaseMetadata::SLUG . '/chapclick-framework.php') {
            return;
        }
        add_filter('update_plugins_github.com', [$this, 'discover'], 10, 3);
        add_filter('plugins_api', [$this, 'details'], 10, 3);
        add_filter('upgrader_pre_download', [$this, 'download'], PHP_INT_MAX, 4);
    }

    private function prerelease(string $installed): bool
    {
        return ReleaseMetadata::allowsPrerelease(
            $installed,
            defined('CHAPCLICK_UPDATE_PRERELEASE') ? constant('CHAPCLICK_UPDATE_PRERELEASE') : null,
            defined('CHAPCLICK_UPDATE_PRERELEASE'),
        );
    }

    private function available(string $installed, bool $fresh = false): ?ReleaseMetadata
    {
        $prerelease = $this->prerelease($installed);
        $key = 'chapclick_release_v1_' . ($prerelease ? 'preview' : 'stable');
        $result = $fresh ? false : get_site_transient($key);
        if ($result === false) {
            $result = $this->client->fetch($prerelease);
            set_site_transient($key, $result ?? [], $result === null ? 300 : 3600);
        }
        $release = ReleaseClient::resolve($result, $prerelease);
        return $release !== null && $release->compatible($installed, PHP_VERSION, wp_get_wp_version()) ? $release : null;
    }

    /** @param array<string, mixed> $data */
    public function discover(mixed $update, array $data, string $plugin): mixed
    {
        if ($plugin !== $this->plugin || ($data['UpdateURI'] ?? null) !== ReleaseMetadata::URI) {
            return $update;
        }
        $version = $data['Version'] ?? null;
        $release = is_string($version) ? $this->available($version) : null;
        if ($release === null || ! class_exists(\ZipArchive::class)) {
            return false;
        }
        return [
            'slug' => ReleaseMetadata::SLUG,
            'version' => $release->version,
            'url' => ReleaseMetadata::URI . '/releases/tag/v' . $release->version,
            'package' => $release->packageUrl(),
            'requires_php' => $release->php,
            'requires' => $release->wordpress,
        ];
    }

    private function installed(): string
    {
        $data = get_file_data(dirname(__DIR__, 2) . '/chapclick-framework.php', ['Version' => 'Version']);
        return $data['Version'] ?? '';
    }

    public function details(mixed $result, string $action, object $args): mixed
    {
        if ($action !== 'plugin_information' || ($args->slug ?? null) !== ReleaseMetadata::SLUG) {
            return $result;
        }
        $release = $this->available($this->installed());
        return (object) [
            'name' => 'ChapClick WordPress Development Framework',
            'slug' => ReleaseMetadata::SLUG,
            'version' => $release->version ?? $this->installed(),
            'homepage' => ReleaseMetadata::URI,
            'requires' => $release->wordpress ?? '6.9',
            'requires_php' => $release->php ?? '8.3',
            'sections' => [
                'description' => esc_html__('Shared development runtime for WordPress plugins and themes.', 'chapclick-framework'),
                'changelog' => '<a href="' . esc_url(ReleaseMetadata::URI . '/releases') . '">' . esc_html__('View release notes on GitHub.', 'chapclick-framework') . '</a>',
            ],
        ];
    }

    /** @param array<string, mixed> $extra */
    public function download(mixed $reply, string $package, mixed $upgrader, array $extra): mixed
    {
        if (($extra['plugin'] ?? null) !== $this->plugin) {
            return $reply;
        }
        if (is_wp_error($reply)) {
            return $reply;
        }
        // Do not accept another filter's unverified local path or a stale update URL.
        $release = $this->available($this->installed(), true);
        if ($reply !== false || $release === null || $package !== $release->packageUrl()) {
            return $this->error();
        }
        $bytes = $this->http->get($package, $release->size);
        if ($bytes === null || strlen($bytes) !== $release->size || ! hash_equals($release->sha256, hash('sha256', $bytes))) {
            return $this->error();
        }
        $path = wp_tempnam('chapclick-update.zip');
        if (! $path) {
            return $this->error();
        }
        if (file_put_contents($path, $bytes) !== $release->size || ! (new PackageVerifier())->verify($path, $release)) {
            wp_delete_file($path);
            return $this->error();
        }
        // Core deletes the returned temporary package after unpacking.
        return $path;
    }

    private function error(): WP_Error
    {
        return new WP_Error('chapclick_update_verification_failed', __('ChapClick could not verify the update package. No update was installed.', 'chapclick-framework'));
    }
}
