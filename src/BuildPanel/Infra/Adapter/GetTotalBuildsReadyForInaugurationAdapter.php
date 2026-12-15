<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Adapter;

use App\BuildPanel\Application\DTO\GetTotalBuildsReadyForInaugurationOutputDTO;
use App\BuildPanel\Application\Interfaces\Adapter\GetTotalBuildsReadyForInaugurationAdapterInterface;

class GetTotalBuildsReadyForInaugurationAdapter implements GetTotalBuildsReadyForInaugurationAdapterInterface
{
    public function toArray(GetTotalBuildsReadyForInaugurationOutputDTO $dto): array
    {
        return ['total' => $dto->totalBuildsReadyForInauguration];
    }
}
