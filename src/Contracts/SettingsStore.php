<?php

declare(strict_types=1);

namespace Chapclick\Contracts;

/** @internal Adapter seam, not a consumer-selectable storage API. */
interface SettingsStore
{
    public function read(SettingsIdentity $id): ?SettingsDocument;

    public function write(SettingsIdentity $id, SettingsDocument $document): void;
}
