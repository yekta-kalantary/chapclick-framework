<?php

declare(strict_types=1);

namespace Chapclick\Contracts;

use Closure;

/** @internal Explicit guarded version replacement; never a consumer storage API. */
interface MigrationStore extends SettingsStore
{
    /** @param Closure(): void $guard */
    public function replaceVersion(
        SettingsIdentity $id,
        SettingsDocument $expected,
        SettingsDocument $desired,
        Closure $guard
    ): void;
}
