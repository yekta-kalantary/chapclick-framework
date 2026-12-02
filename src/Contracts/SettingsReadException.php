<?php

declare(strict_types=1);

namespace Chapclick\Contracts;

use RuntimeException;

/** Public machine-readable read failure. No raw values or storage identifiers. */
final class SettingsReadException extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }
}
