<?php

declare(strict_types=1);

namespace Chapclick\Contracts;

use Closure;

/** A trusted, pure, one-version transformation. Never serialized into the browser schema. */
final readonly class MigrationStep
{
    /** @param Closure(array<string, string|bool|null>): array<string, string|bool|null> $transform */
    public function __construct(public int $fromVersion, public Closure $transform)
    {
    }
}
