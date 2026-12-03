<?php

declare(strict_types=1);

namespace Chapclick\Fields;

final class DatePicker extends Field
{
    public static function make(string $name): self
    {
        return new self('date', $name);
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

    public function min(string $value): self
    {
        $this->node['min'] = $value;
        return $this;
    }

    public function max(string $value): self
    {
        $this->node['max'] = $value;
        return $this;
    }
}
