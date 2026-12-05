<?php

declare(strict_types=1);

namespace Chapclick\Fields;

final class Image extends MediaField
{
    public static function make(string $name): self
    {
        return new self('image', $name);
    }
}
