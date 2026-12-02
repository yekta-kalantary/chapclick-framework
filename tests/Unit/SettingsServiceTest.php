<?php

declare(strict_types=1);

namespace Chapclick\Tests\Unit;

use Chapclick\Contracts\SettingsDocument;
use Chapclick\Contracts\SettingsIdentity;
use Chapclick\Contracts\SettingsStore;
use Chapclick\Core\RegisteredPage;
use Chapclick\Fields\Select;
use Chapclick\Fields\TextInput;
use Chapclick\Fields\Textarea;
use Chapclick\Fields\Toggle;
use Chapclick\Schema\Compiler;
use Chapclick\Settings\CanonicalSettingsReader;
use Chapclick\Settings\SettingsException;
use Chapclick\Settings\SettingsService;
use Chapclick\Settings\ValueValidator;
use PHPUnit\Framework\TestCase;

final class SettingsServiceTest extends TestCase
{
    private SettingsService $service;
    private RegisteredPage $page;
    private MemorySettingsStore $store;

    protected function setUp(): void
    {
        $this->store = new MemorySettingsStore();
        // Pure unit double. Real WordPress sanitizer behavior is covered in integration.
        $validator = new ValueValidator(static fn (string $value, bool $multiline): string => trim(strip_tags($value)));
        $this->service = new SettingsService(
            $this->store,
            $validator,
            static fn (RegisteredPage $page): bool => true,
            new CanonicalSettingsReader($this->store, $validator)
        );
        // Deliberately put dependents before their controllers.
        $this->page = new RegisteredPage('example', 'settings', 'Example', 'manage_options', 1, (new Compiler())->compile([
            Textarea::make('details')->visibleWhen('mode', 'advanced')->required(),
            Select::make('mode')->options(['basic' => 'Basic', 'advanced' => 'Advanced'])
                ->default('basic')->visibleWhen('enabled', true),
            Toggle::make('enabled')->default(true),
            TextInput::make('name')->required()->maxLength(4)->default('Demo'),
        ]));
    }

    public function testDefaultReadDoesNotPersist(): void
    {
        self::assertSame(['details' => '', 'mode' => 'basic', 'enabled' => true, 'name' => 'Demo'], $this->service->read($this->page));
        self::assertSame(0, $this->store->writes);
    }

    public function testTopologicalSavePreservesHiddenBaselineAndIgnoresForgedHiddenValues(): void
    {
        $this->service->save($this->page, ['enabled' => true, 'mode' => 'advanced', 'details' => 'Keep', 'name' => 'Demo']);
        // Hidden controller mode retains advanced, so details is still visible.
        $result = $this->service->save($this->page, [
            'enabled' => false, 'mode' => ['forged'], 'details' => 'Changed', 'name' => '😀',
        ]);
        self::assertSame('advanced', $result['mode']);
        self::assertSame('Changed', $result['details']);
        self::assertSame(false, $result['enabled']);
        self::assertSame($result, $this->service->read($this->page));
    }

    public function testInvalidDocumentNeverWrites(): void
    {
        try {
            $this->service->save($this->page, ['enabled' => 'true', 'name' => '<b></b>']);
            self::fail('Invalid request accepted.');
        } catch (SettingsException $exception) {
            self::assertSame('validation_failed', $exception->reason);
            self::assertSame(['type'], $exception->fields['enabled']);
            self::assertSame(['required'], $exception->fields['name']);
        }
        self::assertSame(0, $this->store->writes);
    }

    public function testMissingVisibleFieldAndUnknownFieldsRejected(): void
    {
        try {
            $this->service->save($this->page, ['enabled' => true, 'name' => 'Demo']);
            self::fail('Missing visible field accepted.');
        } catch (SettingsException $exception) {
            self::assertSame(['missing'], $exception->fields['mode']);
        }
        $this->expectExceptionMessage('invalid_request');
        $this->service->save($this->page, ['unknown' => 'value']);
    }

    public function testDeniedServiceCannotReadStore(): void
    {
        $validator = new ValueValidator(static fn (string $value, bool $multiline): string => $value);
        $denied = new SettingsService(
            $this->store,
            $validator,
            static fn (RegisteredPage $page): bool => false,
            new CanonicalSettingsReader($this->store, $validator)
        );
        $this->expectExceptionMessage('forbidden');
        try {
            $denied->save($this->page, []);
        } finally {
            self::assertSame(0, $this->store->reads);
            self::assertSame(0, $this->store->writes);
        }
    }

    public function testVersionGuardPreventsOverwrite(): void
    {
        $id = new SettingsIdentity('example', 'settings');
        $this->store->write($id, new SettingsDocument(2, ['name' => 'Old']));
        $this->expectExceptionMessage('migration_required');
        try {
            $this->service->save($this->page, ['enabled' => false, 'name' => 'New']);
        } finally {
            self::assertSame(1, $this->store->writes);
            self::assertSame(2, $this->store->read($id)?->settingsVersion);
        }
    }

    public function testUnknownStoredFieldIsNotSilentlyRemoved(): void
    {
        $this->store->write(new SettingsIdentity('example', 'settings'), new SettingsDocument(1, ['old_field' => 'Keep']));
        $this->expectExceptionMessage('migration_required');
        $this->service->read($this->page);
    }

    public function testInvalidStoredValueFailsClosed(): void
    {
        $this->store->write(new SettingsIdentity('example', 'settings'), new SettingsDocument(1, ['enabled' => 'true']));
        $this->expectExceptionMessage('storage_failed');
        $this->service->read($this->page);
    }

    public function testOptionIdentityIsModuleScoped(): void
    {
        $first = new SettingsIdentity('example', 'settings');
        $second = new SettingsIdentity('another', 'settings');
        self::assertSame('chapclick_s_' . hash('sha256', 'example:settings'), $first->optionKey());
        self::assertNotSame($first->optionKey(), $second->optionKey());
    }
}

final class MemorySettingsStore implements SettingsStore
{
    public int $reads = 0;
    public int $writes = 0;
    /** @var array<string, SettingsDocument> */
    private array $documents = [];

    public function read(SettingsIdentity $id): ?SettingsDocument
    {
        ++$this->reads;
        return $this->documents[$id->optionKey()] ?? null;
    }

    public function write(SettingsIdentity $id, SettingsDocument $document): void
    {
        ++$this->writes;
        $this->documents[$id->optionKey()] = $document;
    }
}
