<?php

declare(strict_types=1);

namespace Chapclick\Assets;

/** @internal Resolved, validated production entry and static styles. */
final readonly class AssetBundle
{
    /** @param list<string> $styles */
    public function __construct(public string $entry, public array $styles)
    {
    }
}
