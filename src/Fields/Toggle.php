<?php

declare(strict_types=1);

namespace Chapclick\Fields;

final class Toggle extends Field
{
    public static function make(string $name): self
    {
        return new self('toggle', $name);
    }

    public function default(bool $value): self
    {
        $this->node['default'] = $value;
        return $this;
    }
}
