<?php

declare(strict_types=1);

namespace App\Financial\Infra\Adapter;

use App\BuildPanel\Domain\Enum\ForceEnum;
use App\Financial\Application\DTO\ForceFilterInputDTO;
use App\Financial\Application\DTO\GetTotalInvestedAmountOutputDTO;
use App\Financial\Application\Interfaces\Adapter\GetTotalInvestedAmountAdapterInterface;
use App\Financial\Presentation\Presenter\MoneyPresenter;

class GetTotalInvestedAmountAdapter implements GetTotalInvestedAmountAdapterInterface
{
    public function __construct(
        private readonly MoneyPresenter $moneyPresenter,
    ) {}

    /** @param array{force?: list<string>} $data */
    public function fromArray(array $data): ForceFilterInputDTO
    {
        return new ForceFilterInputDTO(array_map(ForceEnum::from(...), $data['force'] ?? []));
    }

    public function toArray(GetTotalInvestedAmountOutputDTO $dto): array
    {
        return [
            'total_invested_amount' => $dto->totalInvestedAmount,
            'total_invested_amount_formatted' => $this->moneyPresenter->present($dto->totalInvestedAmount),
            'meta' => [
                'applied_filters' => ['force' => $dto->forces],
                'partial_coverage' => $dto->partialCoverage,
                'linked_instruments' => $dto->linkedInstruments,
                'included_instruments' => $dto->includedInstruments,
                'missing_instruments' => $dto->missingInstruments,
                'excluded_shared_instruments' => $dto->excludedSharedInstruments,
                'excluded_shared_invested_amount' => $dto->excludedSharedInvestedAmount,
                'invalid_paid_amounts' => $dto->invalidPaidAmounts,
                'conflicting_paid_amounts' => $dto->conflictingPaidAmounts,
            ],
        ];
    }
}
