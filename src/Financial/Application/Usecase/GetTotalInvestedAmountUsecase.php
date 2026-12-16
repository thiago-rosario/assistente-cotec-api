<?php

declare(strict_types=1);

namespace App\Financial\Application\Usecase;

use App\BuildPanel\Domain\Repository\TechnicalNotebookRepositoryInterface;
use App\Financial\Application\DTO\GetTotalInvestedAmountOutputDTO;
use App\Financial\Application\Interfaces\Service\TotalInvestedAmountCalculatorServiceInterface;
use App\Financial\Application\Interfaces\Usecase\GetTotalInvestedAmountUsecaseInterface;
use App\Financial\Domain\Repository\FinancialInstrumentRepositoryInterface;
use Psr\Log\LoggerInterface;

class GetTotalInvestedAmountUsecase implements GetTotalInvestedAmountUsecaseInterface
{
    public function __construct(
        private readonly TechnicalNotebookRepositoryInterface $technicalNotebookRepository,
        private readonly FinancialInstrumentRepositoryInterface $financialInstrumentRepository,
        private readonly TotalInvestedAmountCalculatorServiceInterface $calculator,
        private readonly LoggerInterface $logger,
    ) {}

    public function __invoke(): GetTotalInvestedAmountOutputDTO
    {
        $operationalInstruments = $this->technicalNotebookRepository->fiplanInstruments();
        $financialInstruments = $this->financialInstrumentRepository->all();
        $result = $this->calculator->calculate($operationalInstruments, $financialInstruments);

        $instrumentNumbersByWarning = [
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
            totalInvestedAmount: $result->totalInvestedAmount,
            partialCoverage: $result->linkedInstruments !== $result->includedInstruments,
            linkedInstruments: $result->linkedInstruments,
            includedInstruments: $result->includedInstruments,
            missingInstruments: count($result->missingInstruments),
            invalidPaidAmounts: count($result->invalidPaidAmounts),
            conflictingPaidAmounts: count($result->conflictingPaidAmounts),
        );
    }
}
