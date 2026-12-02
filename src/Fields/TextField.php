<?php

declare(strict_types=1);

namespace Chapclick\Fields;

/** @internal Common builder implementation for text controls. */
abstract class TextField extends Field
{
    public function required(bool $required = true): static
    {
        $this->node['required'] = $required;
        return $this;
    }

    public function maxLength(int $length): static
    {
        $this->node['maxLength'] = $length;
        return $this;
    }

    public function default(string $value): static
    {
        $this->node['default'] = $value;
        return $this;
    }
}
