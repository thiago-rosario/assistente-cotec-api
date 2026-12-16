<?php

declare(strict_types=1);

namespace App\Financial\Infra\Adapter;

use App\BuildPanel\Domain\Enum\ForceEnum;
use App\Financial\Application\DTO\ForceFilterInputDTO;
use App\Financial\Application\DTO\GetTotalCurrentAmountOutputDTO;
use App\Financial\Application\Interfaces\Adapter\GetTotalCurrentAmountAdapterInterface;
use App\Financial\Presentation\Presenter\MoneyPresenter;

class GetTotalCurrentAmountAdapter implements GetTotalCurrentAmountAdapterInterface
{
    public function __construct(
        private readonly MoneyPresenter $moneyPresenter,
    ) {}

    /** @param array{force?: list<string>} $data */
    public function fromArray(array $data): ForceFilterInputDTO
    {
        return new ForceFilterInputDTO(array_map(ForceEnum::from(...), $data['force'] ?? []));
    }

    public function toArray(GetTotalCurrentAmountOutputDTO $dto): array
    {
        return [
            'total_current_amount' => $dto->totalCurrentAmount,
            'total_current_amount_formatted' => $this->moneyPresenter->present($dto->totalCurrentAmount),
            'meta' => [
                'applied_filters' => ['force' => $dto->forces],
                'partial_coverage' => $dto->partialCoverage,
                'linked_instruments' => $dto->linkedInstruments,
                'included_instruments' => $dto->includedInstruments,
                'missing_instruments' => $dto->missingInstruments,
                'excluded_shared_instruments' => $dto->excludedSharedInstruments,
                'excluded_shared_current_amount' => $dto->excludedSharedCurrentAmount,
                'invalid_current_amounts' => $dto->invalidCurrentAmounts,
                'conflicting_current_amounts' => $dto->conflictingCurrentAmounts,
            ],
        ];
    }
}
