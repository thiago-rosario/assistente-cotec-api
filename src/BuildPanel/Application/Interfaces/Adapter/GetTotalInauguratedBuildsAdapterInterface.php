<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Interfaces\Adapter;

use App\BuildPanel\Application\DTO\GetTotalInauguratedBuildsOutputDTO;

interface GetTotalInauguratedBuildsAdapterInterface
{
    /** @return array{total_inaugurated_builds: int} */
    public function toArray(GetTotalInauguratedBuildsOutputDTO $dto): array;
}
