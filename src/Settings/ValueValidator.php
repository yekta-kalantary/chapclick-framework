<?php

declare(strict_types=1);

namespace Chapclick\Settings;

use Closure;

/** @internal The normalizer is supplied by the WordPress composition root. */
final readonly class ValueValidator
{
    /** @param Closure(string, bool): string $sanitize */
    public function __construct(private Closure $sanitize)
    {
    }

    /**
     * @param array<string, mixed> $field
     * @return string|bool|null
     */
    public function normalize(array $field, mixed $value, bool $required): string|bool|null
    {
        if ($field['type'] === 'toggle') {
            if (! is_bool($value)) {
                throw new SettingsException('type');
            }
            return $value;
        }
        if ($field['type'] === 'select') {
            if ($value === null) {
                if ($required) {
                    throw new SettingsException('required');
                }
                return null;
            }
            if (! is_string($value)) {
                throw new SettingsException('type');
            }
            if (! in_array($value, array_column($field['options'], 'value'), true)) {
                throw new SettingsException('option');
            }
            return $value;
        }
        if (! is_string($value) || preg_match('//u', $value) !== 1) {
            throw new SettingsException('type');
        }
        $normalized = ($this->sanitize)($value, $field['type'] === 'textarea');
        if (preg_match('//u', $normalized) !== 1) {
            throw new SettingsException('type');
        }
        if ($required && trim($normalized) === '') {
            throw new SettingsException('required');
        }
        if (preg_match_all('/./us', $normalized) > $field['maxLength']) {
            throw new SettingsException('length');
        }
        return $normalized;
    }
}
