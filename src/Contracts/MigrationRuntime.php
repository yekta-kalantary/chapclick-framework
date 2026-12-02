<?php

declare(strict_types=1);

namespace Chapclick\Contracts;

/** Additive public API 1.3.0. Only call from trusted, authorized maintenance code. */
interface MigrationRuntime extends SettingsRuntime
{
    /** @throws MigrationException */
    public function migrate(string $module, string $page, bool $dryRun = true): MigrationResult;
}
