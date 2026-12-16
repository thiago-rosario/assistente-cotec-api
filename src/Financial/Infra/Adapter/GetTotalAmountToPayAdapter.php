<?php

declare(strict_types=1);

namespace App\Financial\Infra\Adapter;

use App\BuildPanel\Domain\Enum\ForceEnum;
use App\Financial\Application\DTO\ForceFilterInputDTO;
use App\Financial\Application\DTO\GetTotalAmountToPayOutputDTO;
use App\Financial\Application\Interfaces\Adapter\GetTotalAmountToPayAdapterInterface;
use App\Financial\Presentation\Presenter\MoneyPresenter;

class GetTotalAmountToPayAdapter implements GetTotalAmountToPayAdapterInterface
{
    public function __construct(
        private readonly MoneyPresenter $moneyPresenter,
    ) {}

    /** @param array{force?: list<string>} $data */
    public function fromArray(array $data): ForceFilterInputDTO
    {
        return new ForceFilterInputDTO(array_map(ForceEnum::from(...), $data['force'] ?? []));
    }

    public function toArray(GetTotalAmountToPayOutputDTO $dto): array
    {
        return [
            'total_amount_to_pay' => $dto->totalAmountToPay,
            'total_amount_to_pay_formatted' => $this->moneyPresenter->present($dto->totalAmountToPay),
            'meta' => [
                'applied_filters' => ['force' => $dto->forces],
                'partial_coverage' => $dto->partialCoverage,
                'linked_instruments' => $dto->linkedInstruments,
                'included_instruments' => $dto->includedInstruments,
                'missing_instruments' => $dto->missingInstruments,
                'excluded_shared_instruments' => $dto->excludedSharedInstruments,
                'excluded_shared_amount_to_pay' => $dto->excludedSharedAmountToPay,
                'instruments_with_negative_balance' => $dto->instrumentsWithNegativeBalance,
                'invalid_current_amounts' => $dto->invalidCurrentAmounts,
                'invalid_paid_amounts' => $dto->invalidPaidAmounts,
                'conflicting_current_amounts' => $dto->conflictingCurrentAmounts,
                'conflicting_paid_amounts' => $dto->conflictingPaidAmounts,
            ],
        ];
    }
}
