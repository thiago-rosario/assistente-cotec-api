<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Adapter;

use App\BuildPanel\Application\DTO\GetTotalInauguratedBuildsOutputDTO;
use App\BuildPanel\Application\Interfaces\Adapter\GetTotalInauguratedBuildsAdapterInterface;

class GetTotalInauguratedBuildsAdapter implements GetTotalInauguratedBuildsAdapterInterface
{
    public function toArray(GetTotalInauguratedBuildsOutputDTO $dto): array
    {
        return ['total_inaugurated_builds' => $dto->totalInauguratedBuilds];
    }
}
