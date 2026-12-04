<?php

declare(strict_types=1);

namespace Chapclick\Settings;

use Closure;
use Chapclick\Schema\ScalarRules;
use Chapclick\Schema\ExtendedRules;
use Chapclick\Schema\MediaRules;

/** @internal The normalizer is supplied by the WordPress composition root. */
final readonly class ValueValidator
{
    /**
     * @param Closure(string, bool): string $sanitize
     * @param (Closure(list<string>, list<int>): bool)|null $attachmentAccess
     */
    public function __construct(private Closure $sanitize, private ?Closure $attachmentAccess = null)
    {
    }

    /** @param array<string, mixed> $field */
    public function authorizeMediaChange(array $field, mixed $value): void
    {
        if (! MediaRules::isMedia($field['type'])) {
            return;
        }
        if (! MediaRules::fits($field, $value, false)) {
            throw new SettingsException('type');
        }
        $ids = $value === null ? [] : (is_array($value) ? $value : [$value]);
        if ($this->attachmentAccess === null || ! ($this->attachmentAccess)($field['mimeTypes'], $ids)) {
            throw new SettingsException('attachment');
        }
    }

    /**
     * @param array<string, mixed> $field
     * @return string|bool|int|float|list<string>|list<int>|null
     */
    public function normalize(array $field, mixed $value, bool $required): string|bool|int|float|array|null
    {
        if ($field['type'] === 'toggle' || $field['type'] === 'checkbox') {
            if (! is_bool($value)) {
                throw new SettingsException('type');
            }
            if ($required && ! $value) {
                throw new SettingsException('required');
            }
            return $value;
        }
        if ($field['type'] === 'number' || $field['type'] === 'slider') {
            if ($value === null) {
                if ($field['type'] === 'slider' || $required) {
                    throw new SettingsException('required');
                }
                return null;
            }
            $error = ScalarRules::numberError($field, $value);
            $scaled = ScalarRules::scaled($value);
            if ($error === 'range') {
                throw new SettingsException('range');
            }
            if ($error === 'step') {
                throw new SettingsException('step');
            }
            if ($error !== null || $scaled === null) {
                throw new SettingsException('type');
            }
            return ScalarRules::canonical($scaled);
        }
        if (MediaRules::isMedia($field['type'])) {
            if ($required && ($value === null || $value === [])) {
                throw new SettingsException('required');
            }
            if (! MediaRules::fits($field, $value, false)) {
                throw new SettingsException('type');
            }
            return $value;
        }
        if ($field['type'] === 'multiselect') {
            if (! ExtendedRules::stringList($value)) {
                throw new SettingsException('type');
            }
            if ($required && count($value) < max(1, $field['minItems'])) {
                throw new SettingsException('selection_count');
            }
            $selection = ExtendedRules::selection($field, $value, $required);
            if ($selection === null) {
                throw new SettingsException('selection');
            }
            return $selection;
        }
        if (in_array($field['type'], ['color', 'date', 'time'], true)) {
            if (! is_string($value)) {
                throw new SettingsException('type');
            }
            if ($required && $value === '') {
                throw new SettingsException('required');
            }
            $formatted = ExtendedRules::formatted($field, $value, $required);
            if ($formatted === null) {
                throw new SettingsException('field_format');
            }
            return $formatted;
        }
        if ($field['type'] === 'select' || $field['type'] === 'radio') {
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
        if (in_array($field['type'], ['email', 'url'], true)) {
            // Reject malformed addresses instead of silently turning them into a different address.
            if (! ScalarRules::format($field['type'], $value)) {
                throw new SettingsException('format');
            }
            $normalized = $value;
        } else {
            $normalized = ($this->sanitize)($value, $field['type'] === 'textarea');
        }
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
