<?php

declare(strict_types=1);

namespace Chapclick\Update;

use ZipArchive;

/** @internal Verify every archive member before handing it to WordPress extraction. */
final class PackageVerifier
{
    public function verify(string $path, ReleaseMetadata $release): bool
    {
        if (
            ! class_exists(ZipArchive::class) || ! is_file($path) || filesize($path) !== $release->size
            || ! hash_equals($release->sha256, (string) hash_file('sha256', $path))
        ) {
            return false;
        }
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CHECKCONS | ZipArchive::RDONLY) !== true) {
            return false;
        }
        try {
            return $this->contents($zip, $release);
        } finally {
            $zip->close();
        }
    }

    private function contents(ZipArchive $zip, ReleaseMetadata $release): bool
    {
        if ($zip->numFiles < 1 || $zip->numFiles > 1000) {
            return false;
        }
        $root = ReleaseMetadata::SLUG . '/';
        $hashes = [];
        $header = $build = $manifest = $assets = null;
        $total = 0;
        for ($index = 0; $index < $zip->numFiles; ++$index) {
            $stat = $zip->statIndex($index);
            if ($stat === false || ! str_starts_with($stat['name'], $root)) {
                return false;
            }
            $name = substr($stat['name'], strlen($root));
            if (! self::allowed($name) || isset($hashes[$name])) {
                return false;
            }
            $opsys = $attributes = 0;
            if (
                ! $zip->getExternalAttributesIndex($index, $opsys, $attributes)
                || $opsys !== ZipArchive::OPSYS_UNIX || (($attributes >> 16) & 0170000) !== 0100000
            ) {
                return false;
            }
            $total += $stat['size'];
            if ($total > 20971520) {
                return false;
            }
            $bytes = $zip->getFromIndex($index);
            if ($bytes === false || strlen($bytes) !== $stat['size']) {
                return false;
            }
            $hashes[$name] = hash('sha256', $bytes);
            if ($name === 'chapclick-framework.php') {
                $header = $bytes;
            } elseif ($name === 'BUILD-INFO.json') {
                $build = json_decode($bytes, true, 16);
            } elseif ($name === 'dist/manifest.json') {
                $assets = json_decode($bytes, true, 16);
            } elseif ($name === 'MANIFEST.sha256') {
                $manifest = $bytes;
            }
        }
        $requiredFiles = [
            'chapclick-framework.php', 'BUILD-INFO.json', 'MANIFEST.sha256', 'LICENSE', 'composer.json', 'composer.lock',
            'README.md', 'RELEASE-NOTES.md', 'vendor/autoload.php', 'vendor/composer/LICENSE', 'vendor/composer/installed.json',
            'dist/manifest.json', 'dist/THIRD-PARTY-NOTICES.txt', 'dist/DEPENDENCIES.json', 'third-party/shadcn/LICENSE.md',
        ];
        foreach ($requiredFiles as $required) {
            if (! isset($hashes[$required])) {
                return false;
            }
        }
        if (
            ! is_array($build) || ($build['version'] ?? null) !== $release->version || ($build['commit'] ?? null) !== $release->commit
            || ! is_string($header) || ! is_string($manifest)
        ) {
            return false;
        }
        if (! $this->validAssets($assets, $hashes)) {
            return false;
        }
        $requiredHeaders = [
            'Plugin Name' => 'ChapClick WordPress Development Framework', 'Version' => $release->version,
            'Requires PHP' => $release->php, 'Requires at least' => $release->wordpress,
            'Text Domain' => ReleaseMetadata::SLUG, 'License' => 'GPL-2.0-or-later', 'Update URI' => ReleaseMetadata::URI,
        ];
        foreach ($requiredHeaders as $key => $value) {
            if (
                preg_match_all('/^[ \t]*\*[ \t]*' . preg_quote($key, '/') . ':[ \t]*(.*)$/m', substr($header, 0, 8192), $matches) !== 1
                || trim($matches[1][0]) !== $value
            ) {
                return false;
            }
        }
        unset($hashes['MANIFEST.sha256']);
        ksort($hashes, SORT_STRING);
        $expected = '';
        foreach ($hashes as $name => $hash) {
            $expected .= $hash . '  ' . $name . "\n";
        }
        return hash_equals($expected, $manifest);
    }

    /** @param array<string, string> $hashes */
    private function validAssets(mixed $assets, array $hashes): bool
    {
        if (
            ! is_array($assets) || ! is_array($assets['resources/admin/main.tsx'] ?? null)
            || ($assets['resources/admin/main.tsx']['isEntry'] ?? null) !== true
        ) {
            return false;
        }
        $referenced = [];
        foreach ($assets as $chunk) {
            if (! is_array($chunk) || ! is_string($chunk['file'] ?? null)) {
                return false;
            }
            $paths = [$chunk['file']];
            foreach (['css', 'assets', 'imports', 'dynamicImports'] as $key) {
                $items = $chunk[$key] ?? [];
                if (! is_array($items) || ! array_is_list($items)) {
                    return false;
                }
                foreach ($items as $item) {
                    if (! is_string($item)) {
                        return false;
                    }
                    if ($key === 'imports' || $key === 'dynamicImports') {
                        if (! isset($assets[$item])) {
                            return false;
                        }
                    } else {
                        $paths[] = $item;
                    }
                }
            }
            foreach ($paths as $path) {
                if (! str_starts_with($path, 'assets/') || ! isset($hashes['dist/' . $path])) {
                    return false;
                }
                $referenced['dist/' . $path] = true;
            }
        }
        $hasJs = $hasCss = $hasSource = false;
        foreach ($hashes as $name => $hash) {
            if (str_starts_with($name, 'src/')) {
                $hasSource = true;
            }
            if (str_starts_with($name, 'dist/assets/')) {
                if (! isset($referenced[$name])) {
                    return false;
                }
                $hasJs = $hasJs || str_ends_with($name, '.js');
                $hasCss = $hasCss || str_ends_with($name, '.css');
            }
        }
        return $hasJs && $hasCss && $hasSource;
    }

    private static function allowed(string $name): bool
    {
        $rootFiles = [
            'chapclick-framework.php', 'composer.json', 'composer.lock', 'LICENSE', 'README.md',
            'RELEASE-NOTES.md', 'BUILD-INFO.json', 'MANIFEST.sha256', 'dist/manifest.json', 'dist/THIRD-PARTY-NOTICES.txt',
            'dist/DEPENDENCIES.json', 'third-party/shadcn/LICENSE.md', 'third-party/shadcn/README.md', 'vendor/autoload.php',
        ];
        if (in_array($name, $rootFiles, true)) {
            return true;
        }
        if (str_starts_with($name, 'vendor/composer/')) {
            return in_array(substr($name, 16), ['ClassLoader.php', 'InstalledVersions.php', 'LICENSE', 'installed.json', 'installed.php',
                'autoload_real.php', 'autoload_namespaces.php', 'autoload_classmap.php', 'autoload_psr4.php', 'autoload_static.php', 'platform_check.php'], true);
        }
        return preg_match('~\A(?:src/(?:[A-Za-z0-9_]+/)*[A-Za-z0-9_]+\.php|dist/assets/[A-Za-z0-9_-][A-Za-z0-9._-]*\.(?:js|css)|third-party/npm/(?:@[A-Za-z0-9_-]+/)?[A-Za-z0-9_.-]+/[0-9][A-Za-z0-9.+-]*/(?:LICENSE|SOURCE\.txt))\z~', $name) === 1
            && ! in_array('..', explode('/', $name), true) && ! in_array('.', explode('/', $name), true);
    }
}
