<?php

declare(strict_types=1);

namespace Chapclick\Tests\Unit;

use Chapclick\Admin\Page;
use Chapclick\Admin\AdminScreens;
use Chapclick\Contracts\PageDefinition;
use Chapclick\Contracts\RegistrationException;
use Chapclick\Contracts\SettingsStore;
use Chapclick\Core\FrameworkRuntime;
use Chapclick\Core\ModuleRegistry;
use Chapclick\Settings\CanonicalSettingsReader;
use Chapclick\Settings\RegistrySettingsReader;
use Chapclick\Settings\ValueValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ModuleRegistryTest extends TestCase
{
    private ModuleRegistry $registry;
    private FrameworkRuntime $runtime;

    protected function setUp(): void
    {
        $this->registry = new ModuleRegistry();
        $reader = new CanonicalSettingsReader(
            $this->createStub(SettingsStore::class),
            new ValueValidator(static fn (string $value, bool $multiline): string => $value)
        );
        $this->runtime = new FrameworkRuntime($this->registry, new RegistrySettingsReader($this->registry, $reader));
    }

    private static function page(string $id = 'settings'): Page
    {
        return Page::make($id)
            ->title('Settings')
            ->capability('manage_options')
            ->settingsVersion(1)
            ->schema([]);
    }

    public function testTwoConsumersCanUseSamePageIdAndSnapshotIsImmutable(): void
    {
        $this->registry->open();
        $page = self::page();
        $this->runtime->registerModule('vendor-first', $page);
        $page->title('Mutated')->capability('read')->settingsVersion(2);
        $this->runtime->registerModule('vendor-second', self::page());
        $this->registry->freeze();

        self::assertTrue($this->runtime->hasModule('vendor-first'));
        self::assertTrue($this->runtime->hasModule('vendor-second'));
        $pages = $this->registry->pages();
        self::assertCount(2, $pages);
        self::assertSame('Settings', $pages[0]->title);
        self::assertSame('manage_options', $pages[0]->capability);
        self::assertSame(1, $pages[0]->settingsVersion);
        self::assertNotSame($pages[0]->slug(), $pages[1]->slug());

        $screens = new AdminScreens();
        $screens->remember('toplevel_page_a', $pages[0]);
        self::assertTrue($screens->owns('toplevel_page_a'));
        self::assertSame($pages[0], $screens->page('toplevel_page_a'));
        self::assertFalse($screens->owns('index.php'));
        self::assertNull($screens->page('index.php'));
    }

    public function testScopedRegistryFailsClosedUntilOriginalSiteRestored(): void
    {
        $site = 1;
        $registry = new ModuleRegistry(static function () use (&$site): bool {
            return $site === 1;
        });
        $registry->open();
        $registry->register('vendor-first', self::page());
        $registry->freeze();
        self::assertNotNull($registry->findPage('vendor-first', 'settings'));
        $site = 2;
        self::assertFalse($registry->hasModule('vendor-first'));
        self::assertNull($registry->findPage('vendor-first', 'settings'));
        self::assertSame([], $registry->pages());
        $site = 1;
        self::assertTrue($registry->hasModule('vendor-first'));
        self::assertNotNull($registry->findPage('vendor-first', 'settings'));
    }

    public function testDuplicateModuleDoesNotReplaceOriginal(): void
    {
        $this->registry->open();
        $this->runtime->registerModule('vendor-first', self::page());
        try {
            $this->runtime->registerModule('vendor-first', self::page('other'));
            self::fail('Duplicate registration must be rejected.');
        } catch (RegistrationException $exception) {
            self::assertSame('duplicate_module', $exception->getMessage());
        }

        self::assertCount(1, $this->registry->pages());
        self::assertSame('settings', $this->registry->pages()[0]->id);
        self::assertSame(['registration_rejected'], $this->runtime->diagnostics());
    }

    public function testRegistrationOfMultiplePagesIsAtomic(): void
    {
        $this->registry->open();
        try {
            $this->runtime->registerModule('vendor-first', self::page(), self::page());
            self::fail('Duplicate page must be rejected.');
        } catch (RegistrationException $exception) {
            self::assertSame('duplicate_page', $exception->getMessage());
        }

        self::assertFalse($this->runtime->hasModule('vendor-first'));
        self::assertSame([], $this->registry->pages());
        $this->runtime->registerModule('vendor-first', self::page(), self::page('advanced'));
        self::assertCount(2, $this->registry->pages());
    }

    public function testRegistryCannotPublishIfFrozenDuringDefinitionValidation(): void
    {
        $this->registry->open();
        $definition = new class ($this->registry) implements PageDefinition {
            public function __construct(private ModuleRegistry $registry)
            {
            }

            public function id(): string
            {
                return 'settings';
            }

            public function getCapability(): string
            {
                return 'manage_options';
            }

            public function getSettingsVersion(): int
            {
                return 1;
            }

            public function toSchema(): array
            {
                $this->registry->freeze();
                return [
                    'schemaVersion' => 1,
                    'settingsVersion' => 1,
                    'page' => 'settings',
                    'title' => 'Frozen during validation',
                    'nodes' => [],
                ];
            }
        };
        try {
            $this->runtime->registerModule('vendor-first', $definition);
            self::fail('Registration must not publish after freeze.');
        } catch (RegistrationException $exception) {
            self::assertSame('registration_closed', $exception->getMessage());
        }

        self::assertFalse($this->runtime->hasModule('vendor-first'));
        self::assertSame([], $this->registry->pages());
    }

    public function testRegistrationBeforeOpenIsRejected(): void
    {
        $this->expectException(RegistrationException::class);
        $this->expectExceptionMessage('registration_closed');
        $this->runtime->registerModule('vendor-first', self::page());
    }

    public function testRegistrationAfterFreezeIsRejected(): void
    {
        $this->registry->open();
        $this->registry->freeze();
        $this->expectException(RegistrationException::class);
        $this->expectExceptionMessage('registration_closed');
        $this->runtime->registerModule('vendor-first', self::page());
    }

    public function testRejectsEmptyModule(): void
    {
        $this->registry->open();
        $this->expectException(RegistrationException::class);
        $this->expectExceptionMessage('empty_module');
        $this->runtime->registerModule('vendor-first');
    }

    #[DataProvider('invalidDefinitions')]
    public function testRejectsInvalidDefinition(string $module, Page $page, string $reason): void
    {
        $this->registry->open();
        try {
            $this->runtime->registerModule($module, self::page('valid'), $page);
            self::fail('Invalid module must be rejected.');
        } catch (RegistrationException $exception) {
            self::assertSame($reason, $exception->getMessage());
        }

        self::assertSame([], $this->registry->pages());
        self::assertFalse($this->runtime->hasModule($module));
    }

    public static function invalidDefinitions(): iterable
    {
        yield 'module id' => ['UPPER', self::page(), 'invalid_module_id'];
        yield 'page id' => ['vendor-first', self::page('bad:id'), 'invalid_page_id'];
        yield 'capability' => ['vendor-first', self::page()->capability(''), 'invalid_capability'];
        yield 'version' => ['vendor-first', self::page()->settingsVersion(0), 'invalid_settings_version'];
        yield 'title' => ['vendor-first', self::page()->title(' '), 'invalid_page_schema'];
        yield 'schema' => ['vendor-first', self::page()->schema([['type' => 'unknown']]), 'unsupported_schema'];
    }

    public function testVersionRangeIsInclusiveExclusiveAndFailClosed(): void
    {
        self::assertSame('1.6.0', $this->runtime->apiVersion());
        self::assertTrue($this->runtime->supportsApi('1.0.0', '2.0.0'));
        self::assertTrue($this->runtime->supportsApi('1.1.0', '2.0.0'));
        self::assertTrue($this->runtime->supportsApi('1.2.0', '2.0.0'));
        self::assertTrue($this->runtime->supportsApi('1.3.0', '2.0.0'));
        self::assertTrue($this->runtime->supportsApi('1.4.0', '2.0.0'));
        self::assertTrue($this->runtime->supportsApi('1.5.0', '2.0.0'));
        self::assertTrue($this->runtime->supportsApi('1.6.0', '2.0.0'));
        self::assertFalse($this->runtime->supportsApi('1.6.1', '2.0.0'));
        self::assertFalse($this->runtime->supportsApi('0.9.0', '1.0.0'));
        self::assertFalse($this->runtime->supportsApi('1.0.0', '1.0.0'));
        self::assertFalse($this->runtime->supportsApi('^1.0', '2.0.0'));
    }
}
