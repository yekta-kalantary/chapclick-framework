<?php

declare(strict_types=1);

namespace Chapclick\Fields;

/** @internal Shared builder implementation. Nonempty defaults are deliberately unsupported. */
abstract class MediaField extends Field
{
    public function required(bool $required = true): static
    {
        $this->node['required'] = $required;
        return $this;
    }

    /** @param list<string> $types */
    public function mimeTypes(array $types): static
    {
        $this->node['mimeTypes'] = $types;
        return $this;
    }
}
