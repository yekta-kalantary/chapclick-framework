<?php

declare(strict_types=1);

namespace Chapclick\Contracts;

use InvalidArgumentException;

/** @internal Site-local identity derived from a registered page. */
final readonly class SettingsIdentity
{
    public function __construct(public string $module, public string $page)
    {
        foreach ([$module, $page] as $id) {
            if (preg_match('/\A[a-z][a-z0-9-]{0,47}\z/', $id) !== 1) {
                throw new InvalidArgumentException('Invalid settings identity.');
            }
        }
    }

    public function optionKey(): string
    {
        return 'chapclick_s_' . hash('sha256', $this->module . ':' . $this->page);
    }
}
