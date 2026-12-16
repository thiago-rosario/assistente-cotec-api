<?php

declare(strict_types=1);

namespace App\Financial\Application\Usecase;

use App\BuildPanel\Domain\Repository\TechnicalNotebookRepositoryInterface;
use App\Financial\Application\DTO\ForceFilterInputDTO;
use App\Financial\Application\DTO\GetTotalInvestedAmountOutputDTO;
use App\Financial\Application\Interfaces\Service\TotalInvestedAmountCalculatorServiceInterface;
use App\Financial\Application\Interfaces\Usecase\GetTotalInvestedAmountUsecaseInterface;
use App\Financial\Domain\Repository\FinancialInstrumentRepositoryInterface;
use App\Financial\Domain\ValueObject\InstrumentSelectionValueObject;
use Psr\Log\LoggerInterface;

class GetTotalInvestedAmountUsecase implements GetTotalInvestedAmountUsecaseInterface
{
    public function __construct(
        private readonly TechnicalNotebookRepositoryInterface $technicalNotebookRepository,
        private readonly FinancialInstrumentRepositoryInterface $financialInstrumentRepository,
        private readonly TotalInvestedAmountCalculatorServiceInterface $calculator,
        private readonly LoggerInterface $logger,
    ) {}

    public function __invoke(ForceFilterInputDTO $input): GetTotalInvestedAmountOutputDTO
    {
        $selection = InstrumentSelectionValueObject::from($this->technicalNotebookRepository->fiplanInstrumentsWithForces(), $input->forces);
        $financialInstruments = $this->financialInstrumentRepository->all();
        $result = $this->calculator->calculate($selection, $financialInstruments);

        $instrumentNumbersByWarning = [
            'financial_total_invested_amount_unknown_forces' => $selection->unknownForceInstruments,
            'financial_total_invested_amount_missing_instruments' => $result->missingInstruments,
            'financial_total_invested_amount_invalid_paid_amounts' => $result->invalidPaidAmounts,
            'financial_total_invested_amount_conflicting_paid_amounts' => $result->conflictingPaidAmounts,
        ];

        foreach ($instrumentNumbersByWarning as $warning => $instrumentNumbers) {
            if ($instrumentNumbers !== []) {
                $this->logger->warning($warning, ['instrument_numbers' => $instrumentNumbers]);
            }
        }

        return new GetTotalInvestedAmountOutputDTO(
            forces: array_column($input->forces, 'value'),
            totalInvestedAmount: $result->total,
            partialCoverage: $result->hasPartialCoverage(),
            linkedInstruments: count($selection->linked),
            includedInstruments: $result->includedInstruments,
            missingInstruments: count($result->missingInstruments),
            excludedSharedInstruments: $result->excludedSharedInstruments,
            excludedSharedInvestedAmount: $result->excludedSharedAmount,
            invalidPaidAmounts: count($result->invalidPaidAmounts),
            conflictingPaidAmounts: count($result->conflictingPaidAmounts),
        );
    }
}
