<?php

declare(strict_types=1);

namespace Chapclick\Schema;

/** @internal Structural rules only; WordPress attachment authorization is separate. */
final class MediaRules
{
    public const IMAGES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/avif'];
    public const FILES = [...self::IMAGES, 'application/pdf', 'text/plain', 'audio/mpeg', 'audio/ogg', 'video/mp4', 'video/webm'];
    public const MAX_ITEMS = 100;
    public const MAX_ID = 2147483647;

    public static function isMedia(string $type): bool
    {
        return in_array($type, ['image', 'file', 'gallery'], true);
    }

    /** @phpstan-assert-if-true int $value */
    public static function id(mixed $value): bool
    {
        return is_int($value) && $value >= 1 && $value <= self::MAX_ID;
    }

    /** @phpstan-assert-if-true list<int> $value */
    public static function idList(mixed $value): bool
    {
        if (! is_array($value) || ! array_is_list($value) || count($value) > self::MAX_ITEMS) {
            return false;
        }
        foreach ($value as $item) {
            if (! self::id($item)) {
                return false;
            }
        }
        return count(array_unique($value, SORT_REGULAR)) === count($value);
    }

    /** @return list<string>|null */
    public static function mimes(string $type, mixed $value): ?array
    {
        $allowed = $type === 'file' ? self::FILES : self::IMAGES;
        if (! ExtendedRules::stringList($value) || $value === [] || array_diff($value, $allowed) !== []) {
            return null;
        }
        return $value;
    }

    /**
     * @param array<string, mixed> $field
     * @phpstan-assert-if-true int|list<int>|null $value
     */
    public static function fits(array $field, mixed $value, bool $required): bool
    {
        if ($field['type'] !== 'gallery') {
            return $value === null ? ! $required : self::id($value);
        }
        return self::idList($value)
            && count($value) <= $field['maxItems']
            && (($value === [] && ! $required) || count($value) >= max($field['minItems'], $required ? 1 : 0));
    }
}
