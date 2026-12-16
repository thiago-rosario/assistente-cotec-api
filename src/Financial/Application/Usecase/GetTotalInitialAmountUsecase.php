<?php

declare(strict_types=1);

namespace App\Financial\Application\Usecase;

use App\BuildPanel\Domain\Repository\TechnicalNotebookRepositoryInterface;
use App\Financial\Application\DTO\GetTotalInitialAmountInputDTO;
use App\Financial\Application\DTO\GetTotalInitialAmountOutputDTO;
use App\Financial\Application\Interfaces\Service\TotalInitialAmountCalculatorServiceInterface;
use App\Financial\Application\Interfaces\Usecase\GetTotalInitialAmountUsecaseInterface;
use App\Financial\Domain\Repository\FinancialInstrumentRepositoryInterface;
use Psr\Log\LoggerInterface;

class GetTotalInitialAmountUsecase implements GetTotalInitialAmountUsecaseInterface
{
    public function __construct(
        private readonly TechnicalNotebookRepositoryInterface $technicalNotebookRepository,
        private readonly FinancialInstrumentRepositoryInterface $financialInstrumentRepository,
        private readonly TotalInitialAmountCalculatorServiceInterface $service,
        private readonly LoggerInterface $logger,
    ) {}

    public function __invoke(GetTotalInitialAmountInputDTO $input): GetTotalInitialAmountOutputDTO
    {
        $operationalInstruments = $this->technicalNotebookRepository->fiplanInstrumentsWithForces();
        $financialInstruments = $this->financialInstrumentRepository->initialAmounts();
        $result = $this->service->calculate($operationalInstruments, $financialInstruments, $input->forces);

        $instrumentNumbersByWarning = [
            'financial_total_initial_amount_unknown_forces' => $result->unknownForceInstruments,
            'financial_total_initial_amount_missing_instruments' => $result->missingInstruments,
            'financial_total_initial_amount_invalid_initial_amounts' => $result->invalidInitialAmounts,
            'financial_total_initial_amount_conflicting_initial_amounts' => $result->conflictingInitialAmounts,
        ];

        foreach ($instrumentNumbersByWarning as $warning => $instrumentNumbers) {
            if ($instrumentNumbers !== []) {
                $this->logger->warning($warning, ['instrument_numbers' => $instrumentNumbers]);
            }
        }

        return new GetTotalInitialAmountOutputDTO(
            forces: array_column($input->forces, 'value'),
            excludedSharedInstruments: $result->excludedSharedInstruments,
            excludedSharedInitialAmount: $result->excludedSharedInitialAmount,
            totalInitialAmount: $result->totalInitialAmount,
            partialCoverage: $result->missingInstruments !== [] || $result->invalidInitialAmounts !== [] || $result->conflictingInitialAmounts !== [],
            linkedInstruments: $result->linkedInstruments,
            includedInstruments: $result->includedInstruments,
            missingInstruments: count($result->missingInstruments),
            invalidInitialAmounts: count($result->invalidInitialAmounts),
            conflictingInitialAmounts: count($result->conflictingInitialAmounts),
        );
    }
}
