<?php

declare(strict_types=1);

namespace App\Financial\Infra\Adapter;

use App\Financial\Application\DTO\GetContractValuesComparisonOutputDTO;
use App\Financial\Application\Interfaces\Adapter\GetContractValuesComparisonAdapterInterface;

class GetContractValuesComparisonAdapter implements GetContractValuesComparisonAdapterInterface
{
    public function toArray(GetContractValuesComparisonOutputDTO $dto): array
    {
        return ['contracts' => array_map(static fn (array $item): array => [
            'contract' => $item['contract'],
            'initial_amount' => $item['initialAmount'],
            'current_amount' => $item['currentAmount'],
        ], $dto->contracts)];
    }
}
