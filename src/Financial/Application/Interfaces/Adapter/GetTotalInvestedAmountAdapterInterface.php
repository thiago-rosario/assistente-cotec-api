<?php

declare(strict_types=1);

namespace App\Financial\Application\Interfaces\Adapter;

use App\Financial\Application\DTO\GetTotalInvestedAmountOutputDTO;

interface GetTotalInvestedAmountAdapterInterface
{
    /**
     * @return array{
     *     total_invested_amount: string,
     *     meta: array{
     *         partial_coverage: bool,
     *         linked_instruments: int,
     *         included_instruments: int,
     *         missing_instruments: int,
     *         invalid_paid_amounts: int,
     *         conflicting_paid_amounts: int
     *     }
     * }
     */
    public function toArray(GetTotalInvestedAmountOutputDTO $dto): array;
}
