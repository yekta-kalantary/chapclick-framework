<?php

declare(strict_types=1);

namespace Chapclick\Tests\Unit;

use Chapclick\Assets\Manifest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ManifestTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/chapclick-manifest-' . bin2hex(random_bytes(8));
        mkdir($this->dir . '/assets', 0700, true);
        foreach (['entry.js', 'shared.js', 'lazy.js', 'entry.css', 'shared.css', 'lazy.css'] as $name) {
            file_put_contents($this->dir . '/assets/' . $name, 'fixture');
        }
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/assets/*') ?: [] as $file) {
            unlink($file);
        }
        if (is_file($this->dir . '/manifest.json')) {
            unlink($this->dir . '/manifest.json');
        }
        rmdir($this->dir . '/assets');
        rmdir($this->dir);
    }

    private static function fixture(): array
    {
        return [
            'resources/admin/main.tsx' => [
                'isEntry' => true,
                'file' => 'assets/entry.js',
                'css' => ['assets/entry.css'],
                'imports' => ['_shared.js'],
                'dynamicImports' => ['lazy.ts'],
            ],
            '_shared.js' => [
                'file' => 'assets/shared.js',
                'css' => ['assets/shared.css', 'assets/entry.css'],
            ],
            'lazy.ts' => ['file' => 'assets/lazy.js', 'css' => ['assets/lazy.css']],
        ];
    }

    public function testEntryAndRecursiveStaticCssAreResolvedWithoutDuplicates(): void
    {
        file_put_contents($this->dir . '/manifest.json', json_encode(self::fixture(), JSON_THROW_ON_ERROR));
        $bundle = (new Manifest($this->dir))->load();
        self::assertSame('assets/entry.js', $bundle->entry);
        self::assertSame(['assets/entry.css', 'assets/shared.css'], $bundle->styles);
    }

    public function testMissingManifestFailsClosed(): void
    {
        $this->expectException(RuntimeException::class);
        (new Manifest($this->dir))->load();
    }

    #[DataProvider('invalidPaths')]
    public function testUnsafeOrMissingAssetRejected(string $path): void
    {
        $manifest = self::fixture();
        $manifest['lazy.ts']['file'] = $path;
        file_put_contents($this->dir . '/manifest.json', json_encode($manifest, JSON_THROW_ON_ERROR));
        $this->expectException(RuntimeException::class);
        (new Manifest($this->dir))->load();
    }

    public static function invalidPaths(): iterable
    {
        yield ['../entry.js'];
        yield ['assets/../entry.js'];
        yield ['https://example.test/entry.js'];
        yield ['assets/missing.js'];
        yield ['assets/entry.css'];
    }

    public function testMissingReferencedChunkRejected(): void
    {
        $manifest = self::fixture();
        unset($manifest['_shared.js']);
        file_put_contents($this->dir . '/manifest.json', json_encode($manifest, JSON_THROW_ON_ERROR));
        $this->expectException(RuntimeException::class);
        (new Manifest($this->dir))->load();
    }

    public function testMalformedJsonRejected(): void
    {
        file_put_contents($this->dir . '/manifest.json', '{');
        $this->expectException(RuntimeException::class);
        (new Manifest($this->dir))->load();
    }
}
