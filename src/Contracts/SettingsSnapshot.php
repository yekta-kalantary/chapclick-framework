<?php

declare(strict_types=1);

namespace Chapclick\Contracts;

/** Public immutable point-in-time values; not a writable or live storage handle. */
final readonly class SettingsSnapshot
{
    /**
     * @internal Framework creates snapshots; consumers only read them.
     * @param array<string, string|bool|int|float|null> $values
     */
    public function __construct(
        public string $module,
        public string $page,
        public int $settingsVersion,
        private array $values,
    ) {
    }

    /** @return array<string, string|bool|int|float|null> */
    public function all(): array
    {
        return $this->values;
    }

    public function has(string $field): bool
    {
        return array_key_exists($field, $this->values);
    }

    /** @throws SettingsReadException */
    public function get(string $field): string|bool|int|float|null
    {
        if (! $this->has($field)) {
            throw new SettingsReadException('unknown_field');
        }
        return $this->values[$field];
    }

    /** @throws SettingsReadException */
    public function getString(string $field): string
    {
        $value = $this->get($field);
        if (! is_string($value)) {
            throw new SettingsReadException('type_mismatch');
        }
        return $value;
    }

    /** @throws SettingsReadException */
    public function getBoolean(string $field): bool
    {
        $value = $this->get($field);
        if (! is_bool($value)) {
            throw new SettingsReadException('type_mismatch');
        }
        return $value;
    }

    /** @throws SettingsReadException */
    public function getNumber(string $field): int|float
    {
        $value = $this->get($field);
        if (! is_int($value) && ! is_float($value)) {
            throw new SettingsReadException('type_mismatch');
        }
        return $value;
    }

    /** @throws SettingsReadException */
    public function getNullableNumber(string $field): int|float|null
    {
        $value = $this->get($field);
        if ($value !== null && ! is_int($value) && ! is_float($value)) {
            throw new SettingsReadException('type_mismatch');
        }
        return $value;
    }

    /** @throws SettingsReadException */
    public function getNullableString(string $field): ?string
    {
        $value = $this->get($field);
        if ($value !== null && ! is_string($value)) {
            throw new SettingsReadException('type_mismatch');
        }
        return $value;
    }
}
