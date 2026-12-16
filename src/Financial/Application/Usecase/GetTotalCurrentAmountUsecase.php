<?php

declare(strict_types=1);

namespace App\Financial\Application\Usecase;

use App\BuildPanel\Domain\Repository\TechnicalNotebookRepositoryInterface;
use App\Financial\Application\DTO\ForceFilterInputDTO;
use App\Financial\Application\DTO\GetTotalCurrentAmountOutputDTO;
use App\Financial\Application\Interfaces\Usecase\GetTotalCurrentAmountUsecaseInterface;
use App\Financial\Domain\Repository\FinancialInstrumentRepositoryInterface;
use App\Financial\Domain\ValueObject\InstrumentAmountTotalValueObject;
use App\Financial\Domain\ValueObject\InstrumentSelectionValueObject;
use Psr\Log\LoggerInterface;

class GetTotalCurrentAmountUsecase implements GetTotalCurrentAmountUsecaseInterface
{
    public function __construct(
        private readonly TechnicalNotebookRepositoryInterface $technicalNotebookRepository,
        private readonly FinancialInstrumentRepositoryInterface $financialInstrumentRepository,
        private readonly LoggerInterface $logger,
    ) {}

    public function __invoke(ForceFilterInputDTO $input): GetTotalCurrentAmountOutputDTO
    {
        $selection = InstrumentSelectionValueObject::from($this->technicalNotebookRepository->fiplanInstrumentsWithForces(), $input->forces);
        $financialInstruments = $this->financialInstrumentRepository->currentAmounts();
        $result = InstrumentAmountTotalValueObject::current($selection, $financialInstruments);

        $instrumentNumbersByWarning = [
            'financial_total_current_amount_unknown_forces' => $selection->unknownForceInstruments,
            'financial_total_current_amount_missing_instruments' => $result->missingInstruments,
            'financial_total_current_amount_invalid_current_amounts' => $result->invalidCurrentAmounts,
            'financial_total_current_amount_conflicting_current_amounts' => $result->conflictingCurrentAmounts,
        ];

        foreach ($instrumentNumbersByWarning as $warning => $instrumentNumbers) {
            if ($instrumentNumbers !== []) {
                $this->logger->warning($warning, ['instrument_numbers' => $instrumentNumbers]);
            }
        }

        return new GetTotalCurrentAmountOutputDTO(
            forces: array_column($input->forces, 'value'),
            totalCurrentAmount: $result->total,
            partialCoverage: $result->hasPartialCoverage(),
            linkedInstruments: count($selection->linked),
            includedInstruments: $result->includedInstruments,
            missingInstruments: count($result->missingInstruments),
            excludedSharedInstruments: $result->excludedSharedInstruments,
            excludedSharedCurrentAmount: $result->excludedSharedAmount,
            invalidCurrentAmounts: count($result->invalidCurrentAmounts),
            conflictingCurrentAmounts: count($result->conflictingCurrentAmounts),
        );
    }
}
