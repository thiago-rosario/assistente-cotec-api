<?php

declare(strict_types=1);

namespace App\Financial\Application\Interfaces\Adapter;

use App\Financial\Application\DTO\GetTotalAddendumAmountOutputDTO;
use App\Financial\Application\DTO\GetTotalInitialAmountInputDTO;

interface GetTotalAddendumAmountAdapterInterface
{
    /** @param array{force?: list<string>} $data */
    public function fromArray(array $data): GetTotalInitialAmountInputDTO;

    /**
     * @return array{
     *     total_addendum_amount: string,
     *     total_positive_variation: string,
     *     total_negative_variation: string,
     *     total_addendum_amount_formatted: string,
     *     meta: array{
     *         applied_filters: array{force: list<string>},
     *         excluded_shared_instruments: int,
     *         excluded_shared_addendum_amount: string,
     *         partial_coverage: bool,
     *         linked_instruments: int,
     *         included_instruments: int,
     *         instruments_with_positive_variation: int,
     *         instruments_with_negative_variation: int,
     *         instruments_without_variation: int,
     *         missing_instruments: int,
     *         invalid_initial_amounts: int,
     *         invalid_current_amounts: int,
     *         conflicting_initial_amounts: int,
     *         conflicting_current_amounts: int
     *     }
     * }
     */
    public function toArray(GetTotalAddendumAmountOutputDTO $dto): array;
}
