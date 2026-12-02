<?php

declare(strict_types=1);

namespace Chapclick\Contracts;

use RuntimeException;

final class MigrationException extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }
}
