<?php

declare(strict_types=1);

namespace App\Financial\Application\Interfaces\Adapter;

use App\Financial\Application\DTO\GetTotalInitialAmountInputDTO;
use App\Financial\Application\DTO\GetTotalInitialAmountOutputDTO;

interface GetTotalInitialAmountAdapterInterface
{
    /** @param array{force?: list<string>} $data */
    public function fromArray(array $data): GetTotalInitialAmountInputDTO;

    /**
     * @return array{
     *     total_initial_amount: string,
     *     total_initial_amount_formatted: string,
     *     meta: array{
     *         applied_filters: array{force: list<string>},
     *         excluded_shared_instruments: int,
     *         excluded_shared_initial_amount: string,
     *         partial_coverage: bool,
     *         linked_instruments: int,
     *         included_instruments: int,
     *         missing_instruments: int,
     *         invalid_initial_amounts: int,
     *         conflicting_initial_amounts: int
     *     }
     * }
     */
    public function toArray(GetTotalInitialAmountOutputDTO $dto): array;
}
