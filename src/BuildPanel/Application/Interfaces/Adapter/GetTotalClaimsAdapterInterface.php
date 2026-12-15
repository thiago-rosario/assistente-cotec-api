<?php

declare(strict_types=1);


namespace App\BuildPanel\Application\Interfaces\Adapter;

use App\BuildPanel\Application\DTO\GetTotalClaimsOutputDTO;

interface GetTotalClaimsAdapterInterface
{
    public function toArray(GetTotalClaimsOutputDTO $dto): array;
}
