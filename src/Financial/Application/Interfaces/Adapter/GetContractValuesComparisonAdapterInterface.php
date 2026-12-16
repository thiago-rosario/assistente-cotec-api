<?php

declare(strict_types=1);

namespace App\Financial\Application\Interfaces\Adapter;

use App\Financial\Application\DTO\GetContractValuesComparisonOutputDTO;

interface GetContractValuesComparisonAdapterInterface
{
    /** @return array{contracts:list<array{contract:string,initial_amount:?string,current_amount:?string}>} */
    public function toArray(GetContractValuesComparisonOutputDTO $dto): array;
}
