<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Adapter;

use App\BuildPanel\Application\DTO\GetTotalClaimsOutputDTO;
use App\BuildPanel\Application\Interfaces\Adapter\GetTotalClaimsAdapterInterface;

class GetTotalClaimsAdapter implements GetTotalClaimsAdapterInterface
{
    public function toArray(GetTotalClaimsOutputDTO $dto): array
    {
        return [
            'totalClaims' => $dto->totalClaims,
        ];
    }
}
