<?php

declare(strict_types=1);

namespace Chapclick\Tests\Unit;

use Chapclick\Admin\Page;
use Chapclick\Contracts\Runtime;
use Chapclick\Contracts\SettingsDocument;
use Chapclick\Contracts\SettingsIdentity;
use Chapclick\Contracts\SettingsReadException;
use Chapclick\Contracts\SettingsRuntime;
use Chapclick\Contracts\SettingsStore;
use Chapclick\Core\FrameworkRuntime;
use Chapclick\Core\ModuleRegistry;
use Chapclick\Fields\Select;
use Chapclick\Fields\TextInput;
use Chapclick\Fields\Toggle;
use Chapclick\Settings\CanonicalSettingsReader;
use Chapclick\Settings\RegistrySettingsReader;
use Chapclick\Settings\SettingsException;
use Chapclick\Settings\SettingsService;
use Chapclick\Settings\ValueValidator;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SettingsReaderTest extends TestCase
{
    private ModuleRegistry $registry;
    private FrameworkRuntime $runtime;
    private ReaderTestStore $store;
    private ValueValidator $validator;
    private CanonicalSettingsReader $canonical;
    private int $site = 1;

    protected function setUp(): void
    {
        $this->registry = new ModuleRegistry(fn (): bool => $this->site === 1);
        $this->store = new ReaderTestStore();
        $this->validator = new ValueValidator(static fn (string $value, bool $multiline): string => trim(strip_tags($value)));
        $this->canonical = new CanonicalSettingsReader($this->store, $this->validator);
        $this->runtime = new FrameworkRuntime($this->registry, new RegistrySettingsReader($this->registry, $this->canonical));
        $this->registry->open();
        foreach (['first', 'second'] as $module) {
            $this->runtime->registerModule($module, Page::make('settings')->title('Settings')
                ->capability('manage_options')->settingsVersion(1)->schema([
                    TextInput::make('name')->default('<b>Default</b>'),
                    Toggle::make('enabled')->default(false),
                    Select::make('mode')->options(['basic' => 'Basic'])->default(null)->visibleWhen('enabled', true),
                ]));
        }
    }

    private function expectReason(string $reason, Closure $call): void
    {
        try {
            $call();
            self::fail('Expected settings read failure.');
        } catch (SettingsReadException $exception) {
            self::assertSame($reason, $exception->reason);
            self::assertSame($reason, $exception->getMessage());
        }
    }

    public function testAdditiveContractAndEarlyReadDoesNotTouchStorage(): void
    {
        self::assertInstanceOf(Runtime::class, $this->runtime);
        self::assertInstanceOf(SettingsRuntime::class, $this->runtime);
        self::assertTrue($this->runtime->supportsApi('1.1.0', '2.0.0'));
        $this->expectReason('not_ready', fn () => $this->runtime->settings('first', 'settings'));
        self::assertSame(0, $this->store->reads);
    }

    public function testDefaultsTypedAccessAndSnapshotIsolation(): void
    {
        $this->registry->freeze();
        $snapshot = $this->runtime->settings('first', 'settings');
        self::assertSame('first', $snapshot->module);
        self::assertSame('settings', $snapshot->page);
        self::assertSame(1, $snapshot->settingsVersion);
        self::assertSame('Default', $snapshot->getString('name'));
        self::assertFalse($snapshot->getBoolean('enabled'));
        self::assertTrue($snapshot->has('mode'));
        self::assertNull($snapshot->getNullableString('mode'));
        self::assertNull($snapshot->get('mode'));
        self::assertFalse($snapshot->has('missing'));
        $this->expectReason('unknown_field', fn () => $snapshot->get('missing'));
        $this->expectReason('type_mismatch', fn () => $snapshot->getString('enabled'));
        $this->expectReason('type_mismatch', fn () => $snapshot->getBoolean('name'));
        $this->expectReason('type_mismatch', fn () => $snapshot->getString('mode'));
        $this->expectReason('type_mismatch', fn () => $snapshot->getNullableString('enabled'));
        $copy = $snapshot->all();
        $copy['name'] = 'Changed';
        self::assertSame('Default', $snapshot->getString('name'));
        self::assertSame(1, $this->store->reads);
        self::assertSame(0, $this->store->writes);
    }

    public function testReadsLatestDocumentWithoutFrameworkCacheAndKeepsConsumersSeparate(): void
    {
        $this->registry->freeze();
        $before = $this->runtime->settings('first', 'settings');
        $this->store->write(new SettingsIdentity('first', 'settings'), new SettingsDocument(1, [
            'name' => 'First', 'enabled' => false, 'mode' => 'basic',
        ]));
        $this->store->write(new SettingsIdentity('second', 'settings'), new SettingsDocument(1, ['name' => 'Second']));
        self::assertSame('First', $this->runtime->settings('first', 'settings')->getString('name'));
        self::assertSame('basic', $this->runtime->settings('first', 'settings')->getString('mode'));
        self::assertSame('Second', $this->runtime->settings('second', 'settings')->getString('name'));
        self::assertSame('Default', $before->getString('name'));
        self::assertSame(2, $this->store->writes);
    }

    public function testUnknownAndCrossSiteIdentityRejectedBeforeRead(): void
    {
        $this->registry->freeze();
        $this->expectReason('not_found', fn () => $this->runtime->settings('unknown', 'settings'));
        $this->expectReason('not_found', fn () => $this->runtime->settings('first', 'unknown'));
        $this->site = 2;
        $this->expectReason('site_mismatch', fn () => $this->runtime->settings('first', 'settings'));
        self::assertSame(0, $this->store->reads);
        $this->site = 1;
        self::assertSame('Default', $this->runtime->settings('first', 'settings')->getString('name'));
    }

    public function testScopeCheckedAgainAfterStoreRead(): void
    {
        $this->registry->freeze();
        $this->store->onRead = function (): void {
            $this->site = 2;
        };
        $this->expectReason('site_mismatch', fn () => $this->runtime->settings('first', 'settings'));
        self::assertSame(1, $this->store->reads);
        self::assertSame(0, $this->store->writes);
    }

    #[DataProvider('badDocuments')]
    public function testInvalidStorageFailsClosed(SettingsDocument $document, string $reason): void
    {
        $this->registry->freeze();
        $this->store->write(new SettingsIdentity('first', 'settings'), $document);
        $this->expectReason($reason, fn () => $this->runtime->settings('first', 'settings'));
        self::assertSame(1, $this->store->writes);
    }

    public static function badDocuments(): iterable
    {
        yield 'version' => [new SettingsDocument(2, ['name' => 'Old']), 'migration_required'];
        yield 'unknown field' => [new SettingsDocument(1, ['removed' => 'Old']), 'migration_required'];
        yield 'type' => [new SettingsDocument(1, ['enabled' => 'false']), 'storage_failed'];
        yield 'noncanonical' => [new SettingsDocument(1, ['name' => '<b>Unsafe</b>']), 'storage_failed'];
    }

    public function testAdministrativeAuthorizationIsStillRequired(): void
    {
        $this->registry->freeze();
        $page = $this->registry->findPage('first', 'settings');
        self::assertNotNull($page);
        $admin = new SettingsService($this->store, $this->validator, static fn (): bool => false, $this->canonical);
        foreach (['read', 'save'] as $method) {
            try {
                if ($method === 'read') {
                    $admin->read($page);
                } else {
                    $admin->save($page, []);
                }
                self::fail('Administrative access bypassed.');
            } catch (SettingsException $exception) {
                self::assertSame('forbidden', $exception->reason);
            }
        }
        self::assertSame(0, $this->store->reads);
        self::assertSame(0, $this->store->writes);
        self::assertFalse($this->runtime->settings('first', 'settings')->getBoolean('enabled'));
    }
}

final class ReaderTestStore implements SettingsStore
{
    public int $reads = 0;
    public int $writes = 0;
    public ?Closure $onRead = null;

    /** @var array<string, SettingsDocument> */
    private array $documents = [];

    public function read(SettingsIdentity $id): ?SettingsDocument
    {
        ++$this->reads;
        if ($this->onRead !== null) {
            ($this->onRead)();
        }
        return $this->documents[$id->optionKey()] ?? null;
    }

    public function write(SettingsIdentity $id, SettingsDocument $document): void
    {
        ++$this->writes;
        $this->documents[$id->optionKey()] = $document;
    }
}
