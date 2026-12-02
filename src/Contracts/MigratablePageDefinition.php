<?php

declare(strict_types=1);

namespace Chapclick\Contracts;

interface MigratablePageDefinition extends PageDefinition
{
    /** @return list<MigrationStep> */
    public function migrationSteps(): array;
}
