<?php

declare(strict_types=1);

namespace Chapclick\Contracts;

/** No settings values or raw storage identifiers are exposed in the result. */
final readonly class MigrationResult
{
    public function __construct(
        public string $status,
        public ?int $fromVersion,
        public int $targetVersion,
        public int $steps,
        public bool $dryRun,
    ) {
    }
}
