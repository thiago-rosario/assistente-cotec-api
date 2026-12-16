<?php

declare(strict_types=1);

namespace App\Financial\Application\Interfaces\Adapter;

use App\Financial\Application\DTO\ForceFilterInputDTO;
use App\Financial\Application\DTO\GetTotalInvestedAmountOutputDTO;

interface GetTotalInvestedAmountAdapterInterface
{
    /** @param array{force?: list<string>} $data */
    public function fromArray(array $data): ForceFilterInputDTO;

    /**
     * @return array{
     *     total_invested_amount: string,
     *     total_invested_amount_formatted: string,
     *     meta: array{
     *         applied_filters: array{force: list<string>},
     *         partial_coverage: bool,
     *         linked_instruments: int,
     *         included_instruments: int,
     *         missing_instruments: int,
     *         excluded_shared_instruments: int,
     *         excluded_shared_invested_amount: string,
     *         invalid_paid_amounts: int,
     *         conflicting_paid_amounts: int,
     *     }
     * }
     */
    public function toArray(GetTotalInvestedAmountOutputDTO $dto): array;
}
