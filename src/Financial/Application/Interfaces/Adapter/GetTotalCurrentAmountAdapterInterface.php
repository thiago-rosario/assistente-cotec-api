<?php

declare(strict_types=1);

namespace App\Financial\Application\Interfaces\Adapter;

use App\Financial\Application\DTO\ForceFilterInputDTO;
use App\Financial\Application\DTO\GetTotalCurrentAmountOutputDTO;

interface GetTotalCurrentAmountAdapterInterface
{
    /** @param array{force?: list<string>} $data */
    public function fromArray(array $data): ForceFilterInputDTO;

    /**
     * @return array{
     *     total_current_amount: string,
     *     total_current_amount_formatted: string,
     *     meta: array{
     *         applied_filters: array{force: list<string>},
     *         partial_coverage: bool,
     *         linked_instruments: int,
     *         included_instruments: int,
     *         missing_instruments: int,
     *         excluded_shared_instruments: int,
     *         excluded_shared_current_amount: string,
     *         invalid_current_amounts: int,
     *         conflicting_current_amounts: int,
     *     }
     * }
     */
    public function toArray(GetTotalCurrentAmountOutputDTO $dto): array;
}
