<?php

declare(strict_types=1);

namespace Chapclick\Assets;

use Chapclick\Admin\AdminScreens;
use Chapclick\Schema\MediaRules;
use Chapclick\Settings\CanonicalSettingsReader;
use RuntimeException;
use Closure;

/** @internal Request-local asset loader; only the real owned hook suffix is trusted. */
final class AdminAssets
{
    private bool $loaded = false;
    private ?AssetBundle $bundle = null;

    /** @param Closure(): bool $siteScope */
    public function __construct(
        private readonly AdminScreens $screens,
        private readonly Manifest $manifest,
        private readonly string $pluginFile,
        private readonly Closure $siteScope,
    ) {
    }

    public function available(): bool
    {
        return ($this->siteScope)() && $this->resolve() !== null;
    }

    public function enqueue(string $hookSuffix): void
    {
        $page = $this->screens->page($hookSuffix);
        if (! ($this->siteScope)() || $page === null || is_network_admin() || ! current_user_can($page->capability)) {
            return;
        }

        $bundle = $this->resolve();
        if ($bundle === null) {
            return;
        }
        if (current_user_can('upload_files')) {
            foreach (CanonicalSettingsReader::fields($page->nodes) as $field) {
                if (MediaRules::isMedia($field['type'])) {
                    wp_enqueue_media();
                    break;
                }
            }
        }
        foreach ($bundle->styles as $style) {
            wp_enqueue_style(
                'chapclick-admin-' . substr(hash('sha256', $style), 0, 16),
                plugins_url('dist/' . $style, $this->pluginFile),
                [],
                null
            );
        }
        wp_enqueue_script_module(
            'chapclick-admin',
            plugins_url('dist/' . $bundle->entry, $this->pluginFile),
            [],
            null
        );
    }

    private function resolve(): ?AssetBundle
    {
        if (! $this->loaded) {
            $this->loaded = true;
            try {
                $this->bundle = $this->manifest->load();
            } catch (RuntimeException $exception) {
                // Do not expose server paths or parse errors.
                $this->bundle = null;
            }
        }
        return $this->bundle;
    }
}
