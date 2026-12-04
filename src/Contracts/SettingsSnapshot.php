<?php

declare(strict_types=1);

namespace Chapclick\Contracts;

/** Public immutable point-in-time values; not a writable or live storage handle. */
final readonly class SettingsSnapshot
{
    /**
     * @internal Framework creates snapshots; consumers only read them.
     * @param array<string, string|bool|int|float|list<string>|list<int>|null> $values
     */
    public function __construct(
        public string $module,
        public string $page,
        public int $settingsVersion,
        private array $values,
    ) {
    }

    /** @return array<string, string|bool|int|float|list<string>|list<int>|null> */
    public function all(): array
    {
        return $this->values;
    }

    public function has(string $field): bool
    {
        return array_key_exists($field, $this->values);
    }

    /**
     * @return string|bool|int|float|list<string>|list<int>|null
     * @throws SettingsReadException
     */
    public function get(string $field): string|bool|int|float|array|null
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

    /**
     * @return list<string>
     * @throws SettingsReadException
     */
    public function getStringList(string $field): array
    {
        $value = $this->get($field);
        if (! \Chapclick\Schema\ExtendedRules::stringList($value)) {
            throw new SettingsReadException('type_mismatch');
        }
        return $value;
    }

    /**
     * @return list<int>
     * @throws SettingsReadException
     */
    public function getAttachmentIds(string $field): array
    {
        $value = $this->get($field);
        if (! \Chapclick\Schema\MediaRules::idList($value)) {
            throw new SettingsReadException('type_mismatch');
        }
        return $value;
    }

    /** @throws SettingsReadException */
    public function getAttachmentId(string $field): ?int
    {
        $value = $this->get($field);
        if ($value !== null && ! \Chapclick\Schema\MediaRules::id($value)) {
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
