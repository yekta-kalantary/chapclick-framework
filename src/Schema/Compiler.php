<?php

declare(strict_types=1);

namespace Chapclick\Schema;

use Chapclick\Contracts\NodeDefinition;
use Chapclick\Contracts\RegistrationException;

/** @internal Converts trusted PHP definitions into a bounded typed snapshot. */
final class Compiler
{
    private const MAX_FIELDS = 200;
    private const MAX_NODES = 400;
    private const MAX_BYTES = 262144;

    /** @var array<string, array<string, mixed>> */
    private array $fields = [];
    private int $count = 0;

    /** @return list<array<string, mixed>> */
    public function compile(mixed $nodes): array
    {
        $this->fields = [];
        $this->count = 0;
        $result = $this->nodes($nodes, 1);
        $this->validateConditions();
        $json = json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false || strlen($json) > self::MAX_BYTES) {
            throw new RegistrationException('schema_too_large');
        }
        return $result;
    }

    private function validateConditions(): void
    {
        foreach (array_keys($this->fields) as $name) {
            $seen = [];
            $cursor = $name;
            while (isset($this->fields[$cursor]['visibleWhen'])) {
                if (isset($seen[$cursor])) {
                    throw new RegistrationException('condition_cycle');
                }
                $seen[$cursor] = true;
                $condition = $this->fields[$cursor]['visibleWhen'];
                $target = $condition['field'];
                if (! isset($this->fields[$target])) {
                    throw new RegistrationException('unknown_condition_field');
                }
                $controller = $this->fields[$target];
                if (
                    ($controller['type'] === 'multiselect' || MediaRules::isMedia($controller['type']))
                    || ! $this->validValue($controller, $condition['equals'], false)
                    || ($controller['type'] === 'color' && $condition['equals'] !== strtoupper($condition['equals']))
                ) {
                    throw new RegistrationException('invalid_condition_value');
                }
                $cursor = $target;
            }
        }
    }

    /** @return list<array<string, mixed>> */
    private function nodes(mixed $nodes, int $depth): array
    {
        if (! is_array($nodes) || ! array_is_list($nodes) || $depth > 8) {
            throw new RegistrationException('invalid_schema_nodes');
        }
        $result = [];
        foreach ($nodes as $node) {
            if (++$this->count > self::MAX_NODES) {
                throw new RegistrationException('schema_too_large');
            }
            if ($node instanceof NodeDefinition) {
                $node = $node->toNode();
            }
            if (! is_array($node)) {
                throw new RegistrationException('unsupported_schema');
            }
            $type = $node['type'] ?? null;
            if ($type === 'section' || $type === 'grid') {
                $key = $type === 'section' ? 'label' : 'columns';
                $this->keys($node, ['type', $key, 'children']);
                $value = $node[$key] ?? null;
                if ($type === 'section') {
                    $value = $this->text($value, 1024, true);
                } elseif (! is_int($value) || $value < 1 || $value > 3) {
                    throw new RegistrationException('invalid_grid_columns');
                }
                $result[] = ['type' => $type, $key => $value,
                    'children' => $this->nodes($node['children'] ?? null, $depth + 1)];
                continue;
            }
            if (! in_array($type, ['text', 'textarea', 'toggle', 'select', 'number', 'email', 'url', 'radio', 'checkbox', 'multiselect', 'color', 'date', 'time', 'slider', 'image', 'file', 'gallery'], true)) {
                throw new RegistrationException('unsupported_schema');
            }
            $result[] = $this->field($node, $type);
        }
        return $result;
    }

    /** @param array<mixed> $node @return array<string, mixed> */
    private function field(array $node, string $type): array
    {
        $common = ['type', 'name', 'label', 'description', 'default', 'visibleWhen'];
        $extra = match ($type) {
            'text', 'textarea', 'email', 'url' => ['required', 'maxLength'],
            'select', 'radio' => ['required', 'options'],
            'number', 'slider' => ['required', 'min', 'max', 'step'],
            'multiselect' => ['required', 'options', 'minItems', 'maxItems'],
            'color' => ['required', 'palette'],
            'image', 'file' => ['required', 'mimeTypes'],
            'gallery' => ['required', 'mimeTypes', 'minItems', 'maxItems'],
            'date', 'time' => ['required', 'min', 'max'],
            'checkbox' => ['required'],
            default => [],
        };
        $this->keys($node, [...$common, ...$extra]);
        $name = $node['name'] ?? null;
        if (! is_string($name) || preg_match('/\A[a-z][a-z0-9_]{0,63}\z/', $name) !== 1) {
            throw new RegistrationException('invalid_field_name');
        }
        if (isset($this->fields[$name])) {
            throw new RegistrationException('duplicate_field');
        }
        if (count($this->fields) >= self::MAX_FIELDS) {
            throw new RegistrationException('schema_too_large');
        }
        $field = ['type' => $type, 'name' => $name, 'label' => $this->text($node['label'] ?? null, 1024, true)];
        if (array_key_exists('description', $node)) {
            $field['description'] = $this->text($node['description'], 4096, false);
        }
        if ($type !== 'toggle') {
            $required = $node['required'] ?? false;
            if (! is_bool($required) || (array_key_exists('required', $node) && $node['required'] === null)) {
                throw new RegistrationException('invalid_required');
            }
            $field['required'] = $required;
        }
        if (in_array($type, ['text', 'textarea', 'email', 'url'], true)) {
            $max = array_key_exists('maxLength', $node) ? $node['maxLength'] : 4096;
            if (! is_int($max) || $max < 1 || $max > 4096) {
                throw new RegistrationException('invalid_max_length');
            }
            $field['maxLength'] = $max;
        }
        if ($type === 'number' || $type === 'slider') {
            $fallback = $type === 'slider' ? ['min' => 0, 'max' => 100, 'step' => 1] : [];
            foreach (['min', 'max', 'step'] as $key) {
                $scaled = ScalarRules::scaled($node[$key] ?? $fallback[$key] ?? null);
                if (array_key_exists($key, $node) && ($node[$key] === null || $scaled === null || ($key === 'step' && $scaled <= 0))) {
                    throw new RegistrationException('invalid_number_constraint');
                }
                $field[$key] = $scaled === null ? null : ScalarRules::canonical($scaled);
            }
            if ($field['min'] !== null && $field['max'] !== null && $field['min'] > $field['max']) {
                throw new RegistrationException('invalid_number_constraint');
            }
        }
        if ($type === 'slider' && ($field['min'] >= $field['max'] || ScalarRules::numberError($field, $field['max']) !== null)) {
            throw new RegistrationException('invalid_number_constraint');
        }
        if ($type === 'date' || $type === 'time') {
            foreach (['min', 'max'] as $key) {
                if (array_key_exists($key, $node) && ! ExtendedRules::format($type, $node[$key])) {
                    throw new RegistrationException('invalid_format_constraint');
                }
                $field[$key] = $node[$key] ?? null;
            }
            if ($field['min'] !== null && $field['max'] !== null && strcmp($field['min'], $field['max']) > 0) {
                throw new RegistrationException('invalid_format_constraint');
            }
        }
        if ($type === 'color') {
            $palette = array_key_exists('palette', $node) ? $node['palette'] : [];
            if (! is_array($palette) || ! array_is_list($palette) || count($palette) > 32) {
                throw new RegistrationException('invalid_palette');
            }
            $field['palette'] = [];
            foreach ($palette as $color) {
                if (! is_string($color) || ! ExtendedRules::format('color', $color) || in_array(strtoupper($color), $field['palette'], true)) {
                    throw new RegistrationException('invalid_palette');
                }
                $field['palette'][] = strtoupper($color);
            }
        }
        if (in_array($type, ['select', 'radio', 'multiselect'], true)) {
            $options = $node['options'] ?? null;
            if (! is_array($options) || ! array_is_list($options) || $options === [] || count($options) > 500) {
                throw new RegistrationException('invalid_select_options');
            }
            $values = [];
            $field['options'] = [];
            foreach ($options as $option) {
                if (! is_array($option)) {
                    throw new RegistrationException('invalid_select_options');
                }
                $this->keys($option, ['value', 'label']);
                $value = $this->text($option['value'] ?? null, 256, true);
                if (in_array($value, $values, true)) {
                    throw new RegistrationException('duplicate_select_option');
                }
                $values[] = $value;
                $field['options'][] = ['value' => $value, 'label' => $this->text($option['label'] ?? null, 1024, true)];
            }
        }
        if ($type === 'multiselect') {
            $min = array_key_exists('minItems', $node) ? $node['minItems'] : 0;
            $max = array_key_exists('maxItems', $node) ? $node['maxItems'] : count($field['options']);
            if (! is_int($min) || ! is_int($max) || $min < 0 || $max < 1 || $min > $max || $max > count($field['options'])) {
                throw new RegistrationException('invalid_selection_constraint');
            }
            $field['minItems'] = $min;
            $field['maxItems'] = $max;
            $field['required'] = $field['required'] || $min > 0;
        }
        if (MediaRules::isMedia($type)) {
            $mimes = array_key_exists('mimeTypes', $node) ? $node['mimeTypes'] : ($type === 'file' ? MediaRules::FILES : MediaRules::IMAGES);
            $field['mimeTypes'] = MediaRules::mimes($type, $mimes);
            if ($field['mimeTypes'] === null) {
                throw new RegistrationException('invalid_mime_types');
            }
            if ($type === 'gallery') {
                $min = array_key_exists('minItems', $node) ? $node['minItems'] : 0;
                $max = array_key_exists('maxItems', $node) ? $node['maxItems'] : MediaRules::MAX_ITEMS;
                if (! is_int($min) || ! is_int($max) || $min < 0 || $max < 1 || $min > $max || $max > MediaRules::MAX_ITEMS) {
                    throw new RegistrationException('invalid_selection_constraint');
                }
                $field['minItems'] = $min;
                $field['maxItems'] = $max;
                $field['required'] = $field['required'] || $min > 0;
            }
        }
        $hasDefault = array_key_exists('default', $node);
        $default = $hasDefault ? $node['default'] : match ($type) {
            'toggle', 'checkbox' => false,
            'select', 'radio', 'number' => null,
            'multiselect', 'gallery' => [],
            'image', 'file' => null,
            'slider' => $field['min'],
            default => '',
        };
        if ($hasDefault && MediaRules::isMedia($type) && $default !== ($type === 'gallery' ? [] : null)) {
            throw new RegistrationException('invalid_default');
        }
        if ($hasDefault && ! $this->validValue($field, $default, true)) {
            throw new RegistrationException('invalid_default');
        }
        $scaledDefault = in_array($type, ['number', 'slider'], true) ? ScalarRules::scaled($default) : null;
        $field['default'] = match ($type) {
            'multiselect' => ExtendedRules::selection($field, $default, false),
            'color' => strtoupper($default),
            default => $scaledDefault === null ? $default : ScalarRules::canonical($scaledDefault),
        };
        if (array_key_exists('visibleWhen', $node)) {
            $condition = $node['visibleWhen'];
            if (! is_array($condition)) {
                throw new RegistrationException('invalid_condition');
            }
            $this->keys($condition, ['field', 'equals']);
            $target = $condition['field'] ?? null;
            if (
                ! is_string($target)
                || preg_match('/\A[a-z][a-z0-9_]{0,63}\z/', $target) !== 1
                || ! array_key_exists('equals', $condition)
                || (! is_string($condition['equals']) && ! is_bool($condition['equals']) && $condition['equals'] !== null && ScalarRules::scaled($condition['equals']) === null)
            ) {
                throw new RegistrationException('invalid_condition');
            }
            $scaledEquals = ScalarRules::scaled($condition['equals']);
            $field['visibleWhen'] = ['field' => $target, 'equals' => $scaledEquals === null ? $condition['equals'] : ScalarRules::canonical($scaledEquals)];
        }
        $this->fields[$name] = $field;
        return $field;
    }

    /** @param array<string, mixed> $field */
    private function validValue(array $field, mixed $value, bool $explicit): bool
    {
        if ($field['type'] === 'toggle' || $field['type'] === 'checkbox') {
            return is_bool($value) && (! $explicit || ! ($field['required'] ?? false) || $value);
        }
        if ($field['type'] === 'number' || $field['type'] === 'slider') {
            return $value === null ? $field['type'] === 'number' && (! $explicit || ! $field['required']) : ScalarRules::numberError($field, $value) === null;
        }
        if (MediaRules::isMedia($field['type'])) {
            return MediaRules::fits($field, $value, $explicit && $field['required']);
        }
        if ($field['type'] === 'multiselect') {
            return ExtendedRules::selection($field, $value, $explicit && $field['required']) !== null;
        }
        if (in_array($field['type'], ['color', 'date', 'time'], true)) {
            return ExtendedRules::formatted($field, $value, $explicit && $field['required']) !== null;
        }
        if ($field['type'] === 'select' || $field['type'] === 'radio') {
            if ($value === null) {
                return ! $explicit || ! $field['required'];
            }
            return is_string($value) && in_array($value, array_column($field['options'], 'value'), true);
        }
        if (! is_string($value) || preg_match('//u', $value) !== 1) {
            return false;
        }
        if ($explicit && $field['required'] && trim($value, " \t\n\r\0\x0B") === '') {
            return false;
        }
        return preg_match_all('/./us', $value) <= $field['maxLength']
            && (! in_array($field['type'], ['email', 'url'], true) || ScalarRules::format($field['type'], $value));
    }

    private function text(mixed $value, int $limit, bool $nonblank): string
    {
        if (
            ! is_string($value)
            || strlen($value) > $limit
            || preg_match('//u', $value) !== 1
            || ($nonblank && trim($value) === '')
        ) {
            throw new RegistrationException('invalid_schema_text');
        }
        return $value;
    }

    /** @param array<mixed> $node @param list<string> $allowed */
    private function keys(array $node, array $allowed): void
    {
        if (array_diff(array_keys($node), $allowed) !== []) {
            throw new RegistrationException('unknown_schema_property');
        }
    }
}
