<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Interfaces\Adapter;

use App\BuildPanel\Application\DTO\GetTotalBuildsInProgressOutputDTO;

interface GetTotalBuildsInProgressAdapterInterface
{
    /** @return array{total_builds_in_progress: int} */
    public function toArray(GetTotalBuildsInProgressOutputDTO $dto): array;
}
