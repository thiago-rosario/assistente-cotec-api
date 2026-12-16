<?php

declare(strict_types=1);

namespace App\Financial\Application\Interfaces\Adapter;

use App\Financial\Application\DTO\ForceFilterInputDTO;
use App\Financial\Application\DTO\GetTotalAmountToPayOutputDTO;

interface GetTotalAmountToPayAdapterInterface
{
    /** @param array{force?: list<string>} $data */
    public function fromArray(array $data): ForceFilterInputDTO;

    /**
     * @return array{
     *     total_amount_to_pay: string,
     *     total_amount_to_pay_formatted: string,
     *     meta: array{
     *         applied_filters: array{force: list<string>},
     *         partial_coverage: bool,
     *         linked_instruments: int,
     *         included_instruments: int,
     *         missing_instruments: int,
     *         excluded_shared_instruments: int,
     *         excluded_shared_amount_to_pay: string,
     *         instruments_with_negative_balance: int,
     *         invalid_current_amounts: int,
     *         invalid_paid_amounts: int,
     *         conflicting_current_amounts: int,
     *         conflicting_paid_amounts: int,
     *     }
     * }
     */
    public function toArray(GetTotalAmountToPayOutputDTO $dto): array;
}
