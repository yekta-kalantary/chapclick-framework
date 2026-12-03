<?php

declare(strict_types=1);

namespace Chapclick\Fields;

final class MultiSelect extends Field
{
    public static function make(string $name): self
    {
        return new self('multiselect', $name);
    }

    /** @param array<string|int, string> $options */
    public function options(array $options): self
    {
        $this->node['options'] = [];
        foreach ($options as $value => $label) {
            $this->node['options'][] = ['value' => (string) $value, 'label' => $label];
        }
        return $this;
    }

    public function minItems(int $value): self
    {
        $this->node['minItems'] = $value;
        return $this;
    }

    public function maxItems(int $value): self
    {
        $this->node['maxItems'] = $value;
        return $this;
    }

    public function required(bool $required = true): self
    {
        $this->node['required'] = $required;
        return $this;
    }

    /** @param list<string> $value */
    public function default(array $value): self
    {
        $this->node['default'] = $value;
        return $this;
    }
}
