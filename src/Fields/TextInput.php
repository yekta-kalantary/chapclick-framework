<?php

declare(strict_types=1);

namespace Chapclick\Fields;

final class TextInput extends TextField
{
    public static function make(string $name): self
    {
        return new self('text', $name);
    }
}
