<?php

declare(strict_types=1);

namespace Chapclick\Settings;

use Chapclick\Contracts\MigrationException;
use Chapclick\Contracts\MigrationResult;
use Chapclick\Contracts\MigrationStore;
use Chapclick\Contracts\SettingsDocument;
use Chapclick\Contracts\SettingsIdentity;
use Chapclick\Core\ModuleRegistry;
use Chapclick\Core\RegisteredPage;
use Closure;
use Throwable;

/** @internal Explicit, bounded, one-document migration. */
final class MigrationService
{
    private bool $running = false;

    /** @param Closure(RegisteredPage): bool $authorize */
    public function __construct(
        private readonly ModuleRegistry $registry,
        private readonly MigrationStore $store,
        private readonly ValueValidator $validator,
        private readonly Closure $authorize,
    ) {
    }

    public function migrate(string $module, string $page, bool $dryRun): MigrationResult
    {
        if ($this->running) {
            throw new MigrationException('reentrant');
        }
        if (! $this->registry->isCurrentSite()) {
            throw new MigrationException('site_mismatch');
        }
        if (! $this->registry->isFrozen()) {
            throw new MigrationException('not_ready');
        }
        $definition = $this->registry->findPage($module, $page);
        if ($definition === null) {
            throw new MigrationException('not_found');
        }
        $guard = function () use ($definition): void {
            if (! $this->registry->isCurrentSite()) {
                throw new MigrationException('site_mismatch');
            }
            if (! ($this->authorize)($definition)) {
                throw new MigrationException('forbidden');
            }
        };
        $guard();
        $this->running = true;
        try {
            return $this->run($definition, $dryRun, $guard);
        } finally {
            $this->running = false;
        }
    }

    /** @param Closure(): void $guard */
    private function run(RegisteredPage $page, bool $dryRun, Closure $guard): MigrationResult
    {
        $id = new SettingsIdentity($page->module, $page->id);
        try {
            $source = $this->store->read($id);
        } catch (SettingsException) {
            throw new MigrationException('storage_failed');
        }
        $guard();
        $target = $page->settingsVersion;
        if ($source === null) {
            return new MigrationResult('absent', null, $target, 0, $dryRun);
        }
        $from = $source->settingsVersion;
        if ($from > $target) {
            throw new MigrationException('downgrade_forbidden');
        }
        if ($from === $target) {
            // Check current document with ordinary reader semantics (defaults allowed).
            try {
                (new CanonicalSettingsReader($this->store, $this->validator))->read($page, $guard);
            } catch (SettingsException) {
                throw new MigrationException('storage_failed');
            }
            return new MigrationResult('current', $from, $target, 0, $dryRun);
        }
        if ($target - $from > 32 || ! isset($page->migrations[$from])) {
            throw new MigrationException('missing_step');
        }
        // Validate the entire chain before invoking any callback.
        for ($version = $from; $version < $target; ++$version) {
            if (! isset($page->migrations[$version])) {
                throw new MigrationException('missing_step');
            }
        }
        $values = $source->values;
        $this->checkShape($values);
        for ($version = $from; $version < $target; ++$version) {
            $guard();
            try {
                $values = ($page->migrations[$version]->transform)($values);
            } catch (Throwable) {
                throw new MigrationException('callback_failed');
            }
            $guard();
            $this->checkShape($values);
        }
        $this->validateTarget($page, $values);
        $guard();
        if (! $dryRun) {
            $this->store->replaceVersion($id, $source, new SettingsDocument($target, $values), $guard);
        }
        return new MigrationResult($dryRun ? 'planned' : 'migrated', $from, $target, $target - $from, $dryRun);
    }

    private function checkShape(mixed $values): void
    {
        if (! is_array($values) || count($values) > 200) {
            throw new MigrationException('invalid_document');
        }
        foreach ($values as $name => $value) {
            if (
                ! is_string($name)
                || preg_match('/\A[a-z][a-z0-9_]{0,63}\z/', $name) !== 1
                || ! \Chapclick\Schema\ExtendedRules::shape($value)
            ) {
                throw new MigrationException('invalid_document');
            }
        }
        $encoded = json_encode($values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($encoded === false || strlen($encoded) > 250000) {
            throw new MigrationException('invalid_document');
        }
    }

    /** @param array<string, string|bool|int|float|list<string>|list<int>|null> $values */
    private function validateTarget(RegisteredPage $page, array $values): void
    {
        $fields = CanonicalSettingsReader::fields($page->nodes);
        if (array_diff_key($values, $fields) !== [] || array_diff_key($fields, $values) !== []) {
            throw new MigrationException('invalid_target');
        }
        foreach ($fields as $name => $field) {
            $condition = $field['visibleWhen'] ?? null;
            $visible = $condition === null || $values[$condition['field']] === $condition['equals'];
            try {
                $normalized = $this->validator->normalize($field, $values[$name], $visible && ($field['required'] ?? false));
                // Explicit maintenance must authorize every nonempty attachment reference in the target.
                if ($normalized !== null && $normalized !== []) {
                    $this->validator->authorizeMediaChange($field, $normalized);
                }
            } catch (SettingsException) {
                throw new MigrationException('invalid_target');
            }
            if ($normalized !== $values[$name]) {
                // A migration must explicitly return canonical values; no silent sanitization.
                throw new MigrationException('invalid_target');
            }
        }
    }
}
