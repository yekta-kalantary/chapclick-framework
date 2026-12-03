<?php

declare(strict_types=1);

namespace Chapclick\Schema;

/** @internal Shared by registration and canonical runtime validation. Mirror in the TS decoder. */
final class ScalarRules
{
    private const SCALE = 1000000;
    private const LIMIT = 1000000000;
    private const DOMAIN_LABEL = '[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?';

    public static function scaled(mixed $value): ?float
    {
        if ((! is_int($value) && ! is_float($value)) || ! is_finite((float) $value) || abs($value) > self::LIMIT) {
            return null;
        }
        // Scaled integers are exact in binary64, even on 32-bit PHP. Never cast them to native int.
        $scaled = round($value * self::SCALE);
        return $scaled / self::SCALE === (float) $value ? $scaled : null;
    }

    public static function canonical(float $scaled): int|float
    {
        return fmod($scaled, self::SCALE) === 0.0 ? (int) ($scaled / self::SCALE) : $scaled / self::SCALE;
    }

    /** @param array<string, mixed> $field */
    public static function numberError(array $field, mixed $value): ?string
    {
        $scaled = self::scaled($value);
        if ($scaled === null) {
            return 'type';
        }
        $min = self::scaled($field['min']);
        $max = self::scaled($field['max']);
        $step = self::scaled($field['step']);
        if (($min !== null && $scaled < $min) || ($max !== null && $scaled > $max)) {
            return 'range';
        }
        if ($step !== null && ($step <= 0 || fmod($scaled - ($min ?? 0), $step) !== 0.0)) {
            return 'step';
        }
        return null;
    }

    public static function format(string $type, string $value): bool
    {
        if ($value === '') {
            return true;
        }
        // Deliberately use a portable ASCII subset, not different PHP/browser URL parsers.
        if (preg_match('/\A[\x21-\x7e]+\z/D', $value) !== 1) {
            return false;
        }
        $domain = self::DOMAIN_LABEL . '(?:\.' . self::DOMAIN_LABEL . ')*';
        if ($type === 'email') {
            $atom = '[a-z0-9!#$%&\'*+\/=?^_\x60{|}~-]+';
            $local = $atom . '(?:\.' . $atom . ')*';
            return strlen($value) <= 254
                && preg_match('/\A(' . $local . ')@(' . $domain . ')\z/iD', $value, $parts) === 1
                && strlen($parts[1]) <= 64 && strlen($parts[2]) <= 253 && str_contains($parts[2], '.');
        }
        if ($type === 'url') {
            return preg_match('/\Ahttps?:\/\/(' . $domain . ')(?::([0-9]{1,5}))?(?:[\/?#][a-z0-9._~:\/?#\[\]@!$&()*+,;=%-]*)?\z/iD', $value, $parts) === 1
                && strlen($parts[1]) <= 253
                && (! isset($parts[2]) || ((int) $parts[2] >= 1 && (int) $parts[2] <= 65535))
                && preg_match('/%(?![0-9a-f]{2})/i', $value) === 0;
        }
        return false;
    }
}
