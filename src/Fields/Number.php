<?php

declare(strict_types=1);

namespace Chapclick\Fields;

final class Number extends Field
{
    public static function make(string $name): self
    {
        return new self('number', $name);
    }

    public function required(bool $required = true): self
    {
        $this->node['required'] = $required;
        return $this;
    }

    public function min(int|float $value): self
    {
        $this->node['min'] = $value;
        return $this;
    }

    public function max(int|float $value): self
    {
        $this->node['max'] = $value;
        return $this;
    }

    public function step(int|float $value): self
    {
        $this->node['step'] = $value;
        return $this;
    }

    public function default(int|float|null $value): self
    {
        $this->node['default'] = $value;
        return $this;
    }
}
