<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Interfaces\Adapter;

use App\BuildPanel\Application\DTO\GetTotalBuildsReadyForInaugurationOutputDTO;

interface GetTotalBuildsReadyForInaugurationAdapterInterface
{
    /** @return array{total: int} */
    public function toArray(GetTotalBuildsReadyForInaugurationOutputDTO $dto): array;
}
