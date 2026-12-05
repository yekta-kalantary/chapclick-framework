<?php

declare(strict_types=1);

namespace Chapclick\Fields;

final class Gallery extends MediaField
{
    public static function make(string $name): self
    {
        return new self('gallery', $name);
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
}
