<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Interfaces\Adapter;

use App\BuildPanel\Application\DTO\GetForceDistributionOutputDTO;

interface GetForceDistributionAdapterInterface
{
    public function toArray(GetForceDistributionOutputDTO $dto): array;
}
