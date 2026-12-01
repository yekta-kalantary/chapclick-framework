<?php

declare(strict_types=1);

namespace Chapclick\Assets;

use JsonException;
use RuntimeException;

/** @internal Vite manifest reader. Never accepts user-controlled paths. */
final readonly class Manifest
{
    private const ENTRY = 'resources/admin/main.tsx';

    public function __construct(private string $directory)
    {
    }

    public function load(): AssetBundle
    {
        $base = realpath($this->directory);
        if ($base === false) {
            throw new RuntimeException('missing_asset_directory');
        }
        $file = $base . '/manifest.json';
        if (! is_file($file) || ! is_readable($file) || filesize($file) > 1048576) {
            throw new RuntimeException('missing_asset_manifest');
        }
        $json = file_get_contents($file);
        if ($json === false) {
            throw new RuntimeException('unreadable_asset_manifest');
        }
        try {
            $manifest = json_decode($json, true, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new RuntimeException('invalid_asset_manifest');
        }
        if (! is_array($manifest) || count($manifest) > 512) {
            throw new RuntimeException('invalid_asset_manifest');
        }
        $entry = $manifest[self::ENTRY] ?? null;
        if (! is_array($entry) || ($entry['isEntry'] ?? false) !== true) {
            throw new RuntimeException('missing_asset_entry');
        }

        $visited = [];
        $this->validateChunk($manifest, self::ENTRY, $base, $visited);
        $styles = [];
        $seen = [];
        $this->collectStyles($manifest, self::ENTRY, $seen, $styles);

        return new AssetBundle(
            $this->asset($base, $entry['file'] ?? null, 'js'),
            array_values(array_unique($styles))
        );
    }

    /** @param array<mixed> $manifest @param array<string, bool> $visited */
    private function validateChunk(array $manifest, string $key, string $base, array &$visited): void
    {
        if (isset($visited[$key])) {
            return;
        }
        $visited[$key] = true;
        $chunk = $manifest[$key] ?? null;
        if (! is_array($chunk)) {
            throw new RuntimeException('missing_asset_chunk');
        }

        $this->asset($base, $chunk['file'] ?? null, 'js');
        foreach ($this->strings($chunk['css'] ?? []) as $path) {
            $this->asset($base, $path, 'css');
        }
        foreach ($this->strings($chunk['assets'] ?? []) as $path) {
            $this->asset($base, $path);
        }
        $dependencies = array_merge(
            $this->strings($chunk['imports'] ?? []),
            $this->strings($chunk['dynamicImports'] ?? [])
        );
        foreach ($dependencies as $dependency) {
            $this->validateChunk($manifest, $dependency, $base, $visited);
        }
    }

    /**
     * @param array<mixed> $manifest
     * @param array<string, bool> $seen
     * @param list<string> $styles
     */
    private function collectStyles(array $manifest, string $key, array &$seen, array &$styles): void
    {
        if (isset($seen[$key])) {
            return;
        }
        $seen[$key] = true;
        $chunk = $manifest[$key];
        // Vite's recommended order: entry CSS, then static imported chunks recursively.
        foreach ($this->strings($chunk['css'] ?? []) as $style) {
            $styles[] = $style;
        }
        foreach ($this->strings($chunk['imports'] ?? []) as $dependency) {
            $this->collectStyles($manifest, $dependency, $seen, $styles);
        }
    }

    /** @return list<string> */
    private function strings(mixed $value): array
    {
        if (! is_array($value) || ! array_is_list($value) || count($value) > 512) {
            throw new RuntimeException('invalid_asset_list');
        }
        foreach ($value as $item) {
            if (! is_string($item) || $item === '' || strlen($item) > 512) {
                throw new RuntimeException('invalid_asset_list');
            }
        }
        return $value;
    }

    private function asset(string $base, mixed $path, ?string $extension = null): string
    {
        if (
            ! is_string($path)
            || preg_match('/\Aassets\/[A-Za-z0-9_-][A-Za-z0-9._-]{0,255}\z/', $path) !== 1
            || ($extension !== null && pathinfo($path, PATHINFO_EXTENSION) !== $extension)
        ) {
            throw new RuntimeException('invalid_asset_path');
        }
        $absolute = realpath($base . '/' . $path);
        if (
            $absolute === false
            || ! str_starts_with($absolute, $base . DIRECTORY_SEPARATOR)
            || ! is_file($absolute)
            || ! is_readable($absolute)
        ) {
            throw new RuntimeException('missing_asset_file');
        }
        return $path;
    }
}
