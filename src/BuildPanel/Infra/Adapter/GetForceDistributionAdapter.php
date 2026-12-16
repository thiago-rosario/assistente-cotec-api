<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Adapter;

use App\BuildPanel\Application\DTO\GetForceDistributionOutputDTO;
use App\BuildPanel\Application\Interfaces\Adapter\GetForceDistributionAdapterInterface;

class GetForceDistributionAdapter implements GetForceDistributionAdapterInterface
{
    public function toArray(GetForceDistributionOutputDTO $dto): array
    {
        return ['forces' => array_map(static fn (array $item): array => [
            'force' => $item['force'],
            'total_claims' => $item['totalClaims'],
            'estimated_amount' => $item['estimatedAmount'],
            'invested_amount' => $item['investedAmount'],
        ], $dto->forces)];
    }
}
