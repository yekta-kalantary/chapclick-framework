<?php

declare(strict_types=1);

namespace Chapclick\Settings;

use RuntimeException;

/** @internal Machine codes only; never include request values or database details. */
final class SettingsException extends RuntimeException
{
    /** @param array<string, list<string>> $fields */
    public function __construct(public readonly string $reason, public readonly array $fields = [])
    {
        parent::__construct($reason);
    }

    /** @param array<string, list<string>> $fields */
    public static function validation(array $fields): self
    {
        return new self('validation_failed', $fields);
    }
}
