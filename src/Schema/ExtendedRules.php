<?php

declare(strict_types=1);

namespace Chapclick\Schema;

/** @internal Shared bounded value rules for schema, storage, migration and REST. */
final class ExtendedRules
{
    /**
     * A flat list only. The option schema supplies the stricter membership/order rule.
     *
     * @phpstan-assert-if-true list<string> $value
     */
    public static function stringList(mixed $value): bool
    {
        if (! is_array($value) || ! array_is_list($value) || count($value) > 500) {
            return false;
        }
        foreach ($value as $item) {
            if (! is_string($item) || strlen($item) > 256 || trim($item) === '' || preg_match('//u', $item) !== 1) {
                return false;
            }
        }
        return count(array_unique($value, SORT_STRING)) === count($value);
    }

    /** @param array<string, mixed> $field @return list<string>|null */
    public static function selection(array $field, mixed $value, bool $required): ?array
    {
        if (! self::stringList($value) || count($value) > $field['maxItems']) {
            return null;
        }
        if (($required || $value !== []) && count($value) < max($field['minItems'], $required ? 1 : 0)) {
            return null;
        }
        $ordered = [];
        foreach ($field['options'] as $option) {
            if (in_array($option['value'], $value, true)) {
                $ordered[] = $option['value'];
            }
        }
        return count($ordered) === count($value) ? $ordered : null;
    }

    public static function shape(mixed $value): bool
    {
        return $value === null || is_bool($value)
            || (is_string($value) && preg_match('//u', $value) === 1)
            || ScalarRules::scaled($value) !== null || MediaRules::id($value) || self::stringList($value) || MediaRules::idList($value);
    }

    public static function format(string $type, mixed $value): bool
    {
        if (! is_string($value)) {
            return false;
        }
        if ($type === 'color') {
            return preg_match('/\A#[0-9A-Fa-f]{6}\z/D', $value) === 1;
        }
        if ($type === 'time') {
            return preg_match('/\A(?:[01][0-9]|2[0-3]):[0-5][0-9]\z/D', $value) === 1;
        }
        if ($type === 'date' && preg_match('/\A([0-9]{4})-([0-9]{2})-([0-9]{2})\z/D', $value, $parts) === 1) {
            return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
        }
        return false;
    }

    /** @param array<string, mixed> $field */
    public static function formatted(array $field, mixed $value, bool $required): ?string
    {
        if ($value === '') {
            return $required ? null : '';
        }
        if (! is_string($value) || ! self::format($field['type'], $value)) {
            return null;
        }
        if ($field['type'] === 'color') {
            return strtoupper($value);
        }
        if (
            ($field['min'] !== null && strcmp($value, $field['min']) < 0)
            || ($field['max'] !== null && strcmp($value, $field['max']) > 0)
        ) {
            return null;
        }
        return $value;
    }
}
