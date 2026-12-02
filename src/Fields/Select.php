<?php

declare(strict_types=1);

namespace Chapclick\Fields;

final class Select extends Field
{
    public static function make(string $name): self
    {
        return new self('select', $name);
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

    public function required(bool $required = true): self
    {
        $this->node['required'] = $required;
        return $this;
    }

    public function default(?string $value): self
    {
        $this->node['default'] = $value;
        return $this;
    }
}
