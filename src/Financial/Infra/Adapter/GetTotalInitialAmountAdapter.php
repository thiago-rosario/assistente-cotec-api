<?php

declare(strict_types=1);

namespace App\Financial\Infra\Adapter;

use App\BuildPanel\Domain\Enum\ForceEnum;
use App\Financial\Application\DTO\GetTotalInitialAmountInputDTO;
use App\Financial\Application\DTO\GetTotalInitialAmountOutputDTO;
use App\Financial\Application\Interfaces\Adapter\GetTotalInitialAmountAdapterInterface;
use App\Financial\Presentation\Presenter\MoneyPresenter;

class GetTotalInitialAmountAdapter implements GetTotalInitialAmountAdapterInterface
{
    public function __construct(
        private readonly MoneyPresenter $moneyPresenter,
    ) {}

    /** @param array{force?: list<string>} $data */
    public function fromArray(array $data): GetTotalInitialAmountInputDTO
    {
        return new GetTotalInitialAmountInputDTO(array_map(ForceEnum::from(...), $data['force'] ?? []));
    }

    public function toArray(GetTotalInitialAmountOutputDTO $dto): array
    {
        return [
            'total_initial_amount' => $dto->totalInitialAmount,
            'total_initial_amount_formatted' => $this->moneyPresenter->present($dto->totalInitialAmount),
            'meta' => [
                'applied_filters' => ['force' => $dto->forces],
                'partial_coverage' => $dto->partialCoverage,
                'linked_instruments' => $dto->linkedInstruments,
                'included_instruments' => $dto->includedInstruments,
                'missing_instruments' => $dto->missingInstruments,
                'invalid_initial_amounts' => $dto->invalidInitialAmounts,
                'conflicting_initial_amounts' => $dto->conflictingInitialAmounts,
                'excluded_shared_instruments' => $dto->excludedSharedInstruments,
                'excluded_shared_initial_amount' => $dto->excludedSharedInitialAmount,
            ],
        ];
    }
}
