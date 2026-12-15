<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Adapter;

use App\BuildPanel\Application\DTO\GetTotalBuildsInProgressOutputDTO;
use App\BuildPanel\Application\Interfaces\Adapter\GetTotalBuildsInProgressAdapterInterface;

class GetTotalBuildsInProgressAdapter implements GetTotalBuildsInProgressAdapterInterface
{
    public function toArray(GetTotalBuildsInProgressOutputDTO $dto): array
    {
        return ['total_builds_in_progress' => $dto->totalBuildsInProgress];
    }
}
