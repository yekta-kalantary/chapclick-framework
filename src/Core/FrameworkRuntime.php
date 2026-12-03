<?php

declare(strict_types=1);

namespace Chapclick\Core;

use Chapclick\Contracts\PageDefinition;
use Chapclick\Contracts\RegistrationException;
use Chapclick\Contracts\MigrationRuntime;
use Chapclick\Contracts\MigrationResult;
use Chapclick\Contracts\MigrationException;
use Chapclick\Contracts\SettingsSnapshot;
use Chapclick\Settings\RegistrySettingsReader;
use Chapclick\Settings\MigrationService;

/** @internal */
final class FrameworkRuntime implements MigrationRuntime
{
    /** @internal Build provenance uses this constant; consumers use apiVersion(). */
    public const API_VERSION = '1.5.0';

    /** @var list<string> */
    private array $diagnostics = [];

    public function __construct(
        private readonly ModuleRegistry $registry,
        private readonly RegistrySettingsReader $reader,
        private readonly ?MigrationService $migrations = null,
    ) {
    }

    public function apiVersion(): string
    {
        return self::API_VERSION;
    }

    public function supportsApi(string $minInclusive, string $maxExclusive): bool
    {
        $pattern = '/\A(?:0|[1-9][0-9]*)\.(?:0|[1-9][0-9]*)\.(?:0|[1-9][0-9]*)\z/';
        if (preg_match($pattern, $minInclusive) !== 1 || preg_match($pattern, $maxExclusive) !== 1) {
            return false;
        }
        return version_compare($minInclusive, $maxExclusive, '<')
            && version_compare(self::API_VERSION, $minInclusive, '>=')
            && version_compare(self::API_VERSION, $maxExclusive, '<');
    }

    public function registerModule(string $id, PageDefinition ...$pages): void
    {
        try {
            $this->registry->register($id, ...$pages);
        } catch (RegistrationException $exception) {
            // Diagnostics are request-local, bounded and never contain consumer data.
            if (count($this->diagnostics) < 100) {
                $this->diagnostics[] = 'registration_rejected';
            }
            throw $exception;
        }
    }

    public function hasModule(string $id): bool
    {
        return $this->registry->hasModule($id);
    }

    public function settings(string $module, string $page): SettingsSnapshot
    {
        return $this->reader->read($module, $page);
    }

    public function migrate(string $module, string $page, bool $dryRun = true): MigrationResult
    {
        if ($this->migrations === null) {
            throw new MigrationException('not_ready');
        }
        return $this->migrations->migrate($module, $page, $dryRun);
    }

    /** @return list<string> */
    public function diagnostics(): array
    {
        return $this->diagnostics;
    }
}
