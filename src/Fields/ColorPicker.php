<?php

declare(strict_types=1);

namespace Chapclick\Fields;

final class ColorPicker extends Field
{
    public static function make(string $name): self
    {
        return new self('color', $name);
    }

    public function required(bool $required = true): self
    {
        $this->node['required'] = $required;
        return $this;
    }

    public function default(string $value): self
    {
        $this->node['default'] = $value;
        return $this;
    }

    /** @param list<string> $colors */
    public function palette(array $colors): self
    {
        $this->node['palette'] = $colors;
        return $this;
    }
}
