<?php

declare(strict_types=1);

namespace Chapclick\Tests\Unit;

use Chapclick\Admin\Page;
use Chapclick\Contracts\MigrationException;
use Chapclick\Contracts\MigrationStep;
use Chapclick\Contracts\MigrationStore;
use Chapclick\Contracts\RegistrationException;
use Chapclick\Contracts\SettingsDocument;
use Chapclick\Contracts\SettingsIdentity;
use Chapclick\Core\ModuleRegistry;
use Chapclick\Fields\TextInput;
use Chapclick\Fields\Toggle;
use Chapclick\Settings\MigrationService;
use Chapclick\Settings\ValueValidator;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class MigrationServiceTest extends TestCase
{
    private MigrationMemoryStore $store;
    private ModuleRegistry $registry;
    private MigrationService $service;
    private bool $authorized = true;
    private int $site = 1;

    protected function setUp(): void
    {
        $this->store = new MigrationMemoryStore();
        $this->registry = new ModuleRegistry(fn (): bool => $this->site === 1);
        $this->service = new MigrationService(
            $this->registry,
            $this->store,
            new ValueValidator(static fn (string $value, bool $multiline): string => trim(strip_tags($value))),
            fn (): bool => $this->authorized
        );
    }

    private function page(MigrationStep ...$steps): Page
    {
        return Page::make('settings')->title('Settings')->capability('manage_options')->settingsVersion(3)
            ->schema([TextInput::make('name')->required(), Toggle::make('enabled')->default(false)])
            ->migrations(...$steps);
    }

    private function register(MigrationStep ...$steps): void
    {
        $this->registry->open();
        $this->registry->register('example', $this->page(...$steps));
        $this->registry->freeze();
    }

    private function seed(int $version = 1): void
    {
        $this->store->document = new SettingsDocument($version, ['legacy' => 'Old']);
    }

    private function error(string $reason, Closure $call): void
    {
        try {
            $call();
            self::fail('Expected migration error.');
        } catch (MigrationException $exception) {
            self::assertSame($reason, $exception->reason);
        }
    }

    private function steps(): array
    {
        return [
            new MigrationStep(1, static fn (array $old): array => ['name' => $old['legacy']]),
            new MigrationStep(2, static fn (array $old): array => $old + ['enabled' => false]),
        ];
    }

    public function testDryRunCommitAndIdempotence(): void
    {
        $this->register(...$this->steps());
        $this->seed();
        $plan = $this->service->migrate('example', 'settings', true);
        self::assertSame('planned', $plan->status);
        self::assertSame(1, $plan->fromVersion);
        self::assertSame(3, $plan->targetVersion);
        self::assertSame(2, $plan->steps);
        self::assertTrue($plan->dryRun);
        self::assertSame(0, $this->store->writes);
        self::assertSame(['legacy' => 'Old'], $this->store->document?->values);
        $result = $this->service->migrate('example', 'settings', false);
        self::assertSame('migrated', $result->status);
        self::assertSame(['name' => 'Old', 'enabled' => false], $this->store->document?->values);
        self::assertSame(3, $this->store->document?->settingsVersion);
        self::assertSame('current', $this->service->migrate('example', 'settings', false)->status);
        self::assertSame(1, $this->store->writes);
    }

    public function testAbsentDoesNotInitializeAndFutureVersionCannotDowngrade(): void
    {
        $this->register(...$this->steps());
        self::assertSame('absent', $this->service->migrate('example', 'settings', false)->status);
        $this->seed(4);
        $this->error('downgrade_forbidden', fn () => $this->service->migrate('example', 'settings', false));
        self::assertSame(0, $this->store->writes);
    }

    public function testAuthorizationAndSiteScopeBeforeStorage(): void
    {
        $this->error('not_ready', fn () => $this->service->migrate('example', 'settings', false));
        $this->register(...$this->steps());
        $this->error('not_found', fn () => $this->service->migrate('unknown', 'settings', false));
        $this->authorized = false;
        $this->error('forbidden', fn () => $this->service->migrate('example', 'settings', true));
        $this->site = 2;
        $this->error('site_mismatch', fn () => $this->service->migrate('example', 'settings', false));
        self::assertSame(0, $this->store->reads);
    }

    public function testMissingChainDoesNotRunCallbacks(): void
    {
        $calls = 0;
        $this->register(new MigrationStep(2, static function (array $old) use (&$calls): array {
            ++$calls;
            return $old;
        }));
        $this->seed();
        $this->error('missing_step', fn () => $this->service->migrate('example', 'settings', false));
        self::assertSame(0, $calls);
        self::assertSame(0, $this->store->writes);
    }

    #[DataProvider('invalidOutputs')]
    public function testInvalidTargetNeverWrites(array $values, string $reason): void
    {
        $this->register(
            new MigrationStep(1, static fn (array $old): array => $old),
            new MigrationStep(2, static fn (array $old): array => $values)
        );
        $this->seed();
        $this->error($reason, fn () => $this->service->migrate('example', 'settings', false));
        self::assertSame(0, $this->store->writes);
        self::assertSame(['legacy' => 'Old'], $this->store->document?->values);
    }

    public static function invalidOutputs(): iterable
    {
        yield 'missing' => [['name' => 'Old'], 'invalid_target'];
        yield 'unknown' => [['name' => 'Old', 'enabled' => false, 'extra' => 'x'], 'invalid_target'];
        yield 'required' => [['name' => '', 'enabled' => false], 'invalid_target'];
        yield 'wrong type' => [['name' => 'Old', 'enabled' => 'false'], 'invalid_target'];
        yield 'not canonical' => [['name' => '<b>Old</b>', 'enabled' => false], 'invalid_target'];
        yield 'wrong field list' => [['name' => ['x'], 'enabled' => false], 'invalid_target'];
        yield 'nested' => [['name' => [['x']], 'enabled' => false], 'invalid_document'];
    }

    public function testCallbackExceptionAndConflictLeaveSourceIntact(): void
    {
        $this->register(new MigrationStep(1, static function (array $old): array {
            throw new RuntimeException('private data');
        }), $this->steps()[1]);
        $this->seed();
        $this->error('callback_failed', fn () => $this->service->migrate('example', 'settings', false));
        self::assertSame(0, $this->store->writes);
    }

    public function testCommitConflictAndGuardRecheck(): void
    {
        $this->register(...$this->steps());
        $this->seed();
        $this->store->beforeCommit = function (): void {
            $this->store->document = new SettingsDocument(1, ['legacy' => 'Concurrent']);
        };
        $this->error('conflict', fn () => $this->service->migrate('example', 'settings', false));
        self::assertSame(['legacy' => 'Concurrent'], $this->store->document?->values);
        $this->store->beforeCommit = function (): void {
            $this->authorized = false;
        };
        $this->error('forbidden', fn () => $this->service->migrate('example', 'settings', false));
        self::assertSame(0, $this->store->writes);
    }

    public function testDuplicateOrGappedRegistrationIsAtomic(): void
    {
        $this->registry->open();
        $step = $this->steps()[0];
        foreach ([$this->page($step, $step), $this->page($step)] as $page) {
            try {
                $this->registry->register('example', $page);
                self::fail('Invalid migration registry accepted.');
            } catch (RegistrationException $exception) {
                self::assertSame('invalid_migration_chain', $exception->getMessage());
            }
            self::assertFalse($this->registry->hasModule('example'));
        }
        $this->registry->register('example', $this->page(...$this->steps()));
        $this->registry->freeze();
        self::assertArrayNotHasKey('migrations', $this->registry->findPage('example', 'settings')?->schema() ?? []);
    }
}

final class MigrationMemoryStore implements MigrationStore
{
    public ?SettingsDocument $document = null;
    public int $reads = 0;
    public int $writes = 0;
    public ?Closure $beforeCommit = null;

    public function read(SettingsIdentity $id): ?SettingsDocument
    {
        ++$this->reads;
        return $this->document;
    }

    public function write(SettingsIdentity $id, SettingsDocument $document): void
    {
        ++$this->writes;
        $this->document = $document;
    }

    public function replaceVersion(SettingsIdentity $id, SettingsDocument $expected, SettingsDocument $desired, Closure $guard): void
    {
        if ($this->beforeCommit !== null) {
            ($this->beforeCommit)();
        }
        $guard();
        if ($this->document?->toArray() !== $expected->toArray()) {
            throw new MigrationException('conflict');
        }
        $this->write($id, $desired);
    }
}
