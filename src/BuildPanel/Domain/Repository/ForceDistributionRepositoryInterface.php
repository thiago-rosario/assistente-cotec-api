<?php

declare(strict_types=1);

namespace App\BuildPanel\Domain\Repository;

interface ForceDistributionRepositoryInterface
{
    /** @return list<array{force:?string,stage:?string,estimatedAmount:mixed,instrument:?string}> */
    public function forceDistributionRecords(): array;
}
