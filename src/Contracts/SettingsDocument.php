<?php

declare(strict_types=1);

namespace Chapclick\Contracts;

/** @internal Immutable site-local settings document. */
final readonly class SettingsDocument
{
    /** @param array<string, string|bool|int|float|list<string>|list<int>|null> $values */
    public function __construct(public int $settingsVersion, public array $values)
    {
    }

    /** @return array{settingsVersion: int, values: array<string, string|bool|int|float|list<string>|list<int>|null>} */
    public function toArray(): array
    {
        $values = $this->values;
        ksort($values, SORT_STRING);
        return ['settingsVersion' => $this->settingsVersion, 'values' => $values];
    }
}
