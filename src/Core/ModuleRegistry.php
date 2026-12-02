<?php

declare(strict_types=1);

namespace Chapclick\Core;

use Chapclick\Contracts\PageDefinition;
use Chapclick\Contracts\MigratablePageDefinition;
use Chapclick\Contracts\MigrationStep;
use Chapclick\Contracts\RegistrationException;
use Chapclick\Schema\Compiler;
use Closure;

/** @internal */
final class ModuleRegistry
{
    /** @var array<string, array<string, RegisteredPage>> */
    private array $modules = [];

    private bool $open = false;
    private bool $frozen = false;
    private bool $registering = false;

    /** @param (Closure(): bool)|null $siteScope */
    public function __construct(private readonly ?Closure $siteScope = null)
    {
    }

    public function isCurrentSite(): bool
    {
        return $this->siteScope === null || ($this->siteScope)();
    }

    public function open(): void
    {
        if (! $this->isCurrentSite() || $this->frozen || $this->open) {
            throw new RegistrationException('registration_closed');
        }
        $this->open = true;
    }

    public function close(): void
    {
        $this->open = false;
    }

    public function freeze(): void
    {
        $this->close();
        $this->frozen = true;
    }

    public function isFrozen(): bool
    {
        return $this->frozen;
    }

    public function register(string $module, PageDefinition ...$pages): void
    {
        $this->requireRegistrationOpen();
        if ($this->registering) {
            throw new RegistrationException('registration_closed');
        }
        if (! self::validId($module)) {
            throw new RegistrationException('invalid_module_id');
        }
        if (isset($this->modules[$module])) {
            throw new RegistrationException('duplicate_module');
        }
        if ($pages === []) {
            throw new RegistrationException('empty_module');
        }

        $this->registering = true;
        try {
            $staged = $this->validatePages($module, ...$pages);
            $this->requireRegistrationOpen();
            $this->modules[$module] = $staged;
        } finally {
            $this->registering = false;
        }
    }

    private function requireRegistrationOpen(): void
    {
        if (! $this->isCurrentSite() || ! $this->open || $this->frozen) {
            throw new RegistrationException('registration_closed');
        }
    }

    /** @return array<string, RegisteredPage> */
    private function validatePages(string $module, PageDefinition ...$pages): array
    {
        // Publish only after every definition has passed validation.
        $staged = [];
        foreach ($pages as $page) {
            $id = $page->id();
            if (! self::validId($id)) {
                throw new RegistrationException('invalid_page_id');
            }
            if (isset($staged[$id])) {
                throw new RegistrationException('duplicate_page');
            }

            $capability = $page->getCapability();
            $version = $page->getSettingsVersion();
            $schema = $page->toSchema();
            $title = $schema['title'] ?? null;

            if (preg_match('/\A[a-zA-Z0-9_-]{1,128}\z/', $capability) !== 1) {
                throw new RegistrationException('invalid_capability');
            }
            if ($version < 1 || $version > 9007199254740991) {
                throw new RegistrationException('invalid_settings_version');
            }
            if (
                ! is_string($title)
                || trim($title) === ''
                || preg_match('//u', $title) !== 1
                || strlen($title) > 1024
                || ($schema['schemaVersion'] ?? null) !== 1
                || ($schema['settingsVersion'] ?? null) !== $version
                || ($schema['page'] ?? null) !== $id
                || array_diff(array_keys($schema), ['schemaVersion', 'settingsVersion', 'page', 'title', 'nodes']) !== []
            ) {
                throw new RegistrationException('invalid_page_schema');
            }
            $nodes = (new Compiler())->compile($schema['nodes'] ?? null);
            $migrations = $this->validateMigrations($page, $version);
            $staged[$id] = new RegisteredPage($module, $id, $title, $capability, $version, $nodes, $migrations);
        }

        return $staged;
    }

    /** @return array<int, MigrationStep> */
    private function validateMigrations(PageDefinition $page, int $target): array
    {
        if (! $page instanceof MigratablePageDefinition) {
            return [];
        }
        $steps = $page->migrationSteps();
        if (count($steps) > 32) {
            throw new RegistrationException('invalid_migration_chain');
        }
        $map = [];
        foreach ($steps as $step) {
            if ($step->fromVersion < 1 || $step->fromVersion >= $target || isset($map[$step->fromVersion])) {
                throw new RegistrationException('invalid_migration_chain');
            }
            $map[$step->fromVersion] = $step;
        }
        ksort($map, SORT_NUMERIC);
        $next = $target - count($map);
        foreach (array_keys($map) as $version) {
            if ($version !== $next++) {
                throw new RegistrationException('invalid_migration_chain');
            }
        }
        return $map;
    }

    public function findPage(string $module, string $page): ?RegisteredPage
    {
        return $this->frozen && $this->isCurrentSite() ? ($this->modules[$module][$page] ?? null) : null;
    }

    public function hasModule(string $id): bool
    {
        return $this->isCurrentSite() && isset($this->modules[$id]);
    }

    /** @return list<RegisteredPage> */
    public function pages(): array
    {
        if (! $this->isCurrentSite()) {
            return [];
        }
        $pages = [];
        foreach ($this->modules as $modulePages) {
            foreach ($modulePages as $page) {
                $pages[] = $page;
            }
        }
        return $pages;
    }

    private static function validId(string $id): bool
    {
        return preg_match('/\A[a-z][a-z0-9-]{0,47}\z/', $id) === 1;
    }
}
