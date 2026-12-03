<?php

declare(strict_types=1);

namespace Chapclick\Fields;

final class Checkbox extends Field
{
    public static function make(string $name): self
    {
        return new self('checkbox', $name);
    }

    public function required(bool $required = true): self
    {
        $this->node['required'] = $required;
        return $this;
    }

    public function default(bool $value): self
    {
        $this->node['default'] = $value;
        return $this;
    }
}
