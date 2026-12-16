<?php

declare(strict_types=1);

namespace App\Financial\Infra\Adapter;

use App\BuildPanel\Domain\Enum\ForceEnum;
use App\Financial\Application\DTO\GetTotalAddendumAmountOutputDTO;
use App\Financial\Application\DTO\GetTotalInitialAmountInputDTO;
use App\Financial\Application\Interfaces\Adapter\GetTotalAddendumAmountAdapterInterface;
use App\Financial\Presentation\Presenter\MoneyPresenter;

class GetTotalAddendumAmountAdapter implements GetTotalAddendumAmountAdapterInterface
{
    public function __construct(
        private readonly MoneyPresenter $moneyPresenter,
    ) {}

    /** @param array{force?: list<string>} $data */
    public function fromArray(array $data): GetTotalInitialAmountInputDTO
    {
        return new GetTotalInitialAmountInputDTO(array_map(ForceEnum::from(...), $data['force'] ?? []));
    }

    public function toArray(GetTotalAddendumAmountOutputDTO $dto): array
    {
        return [
            'total_addendum_amount' => $dto->totalAddendumAmount,
            'total_positive_variation' => $dto->totalPositiveVariation,
            'total_negative_variation' => $dto->totalNegativeVariation,
            'total_addendum_amount_formatted' => $this->moneyPresenter->present($dto->totalAddendumAmount),
            'meta' => [
                'applied_filters' => ['force' => $dto->forces],
                'partial_coverage' => $dto->partialCoverage,
                'linked_instruments' => $dto->linkedInstruments,
                'included_instruments' => $dto->includedInstruments,
                'instruments_with_positive_variation' => $dto->instrumentsWithPositiveVariation,
                'instruments_with_negative_variation' => $dto->instrumentsWithNegativeVariation,
                'instruments_without_variation' => $dto->instrumentsWithoutVariation,
                'missing_instruments' => $dto->missingInstruments,
                'invalid_initial_amounts' => $dto->invalidInitialAmounts,
                'invalid_current_amounts' => $dto->invalidCurrentAmounts,
                'conflicting_initial_amounts' => $dto->conflictingInitialAmounts,
                'conflicting_current_amounts' => $dto->conflictingCurrentAmounts,
                'excluded_shared_instruments' => $dto->excludedSharedInstruments,
                'excluded_shared_addendum_amount' => $dto->excludedSharedAddendumAmount,
            ],
        ];
    }
}
