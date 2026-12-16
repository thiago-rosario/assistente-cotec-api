<?php

declare(strict_types=1);

namespace App\Financial\Application\Usecase;

use App\BuildPanel\Domain\Repository\TechnicalNotebookRepositoryInterface;
use App\Financial\Application\DTO\GetTotalAddendumAmountOutputDTO;
use App\Financial\Application\DTO\GetTotalInitialAmountInputDTO;
use App\Financial\Application\Interfaces\Usecase\GetTotalAddendumAmountUsecaseInterface;
use App\Financial\Domain\Repository\FinancialInstrumentRepositoryInterface;
use App\Financial\Domain\ValueObject\GetTotalAddendumAmountValueObject;
use App\Financial\Domain\ValueObject\InstrumentSelectionValueObject;
use Psr\Log\LoggerInterface;

class GetTotalAddendumAmountUsecase implements GetTotalAddendumAmountUsecaseInterface
{
    public function __construct(
        private readonly TechnicalNotebookRepositoryInterface $technicalNotebookRepository,
        private readonly FinancialInstrumentRepositoryInterface $financialInstrumentRepository,
        private readonly LoggerInterface $logger,
    ) {}

    public function __invoke(GetTotalInitialAmountInputDTO $input): GetTotalAddendumAmountOutputDTO
    {
        $operationalInstruments = $this->technicalNotebookRepository->fiplanInstrumentsWithForces();
        $selection = InstrumentSelectionValueObject::from($operationalInstruments, $input->forces);
        $financialInstruments = $this->financialInstrumentRepository->initialAndCurrentAmounts();
        $result = GetTotalAddendumAmountValueObject::calculate($selection, $financialInstruments);

        $instrumentNumbersByWarning = [
            'financial_total_addendum_amount_unknown_forces' => $selection->unknownForceInstruments,
            'financial_total_addendum_amount_missing_instruments' => $result->missingInstruments,
            'financial_total_addendum_amount_invalid_initial_amounts' => $result->invalidInitialAmounts,
            'financial_total_addendum_amount_invalid_current_amounts' => $result->invalidCurrentAmounts,
            'financial_total_addendum_amount_conflicting_initial_amounts' => $result->conflictingInitialAmounts,
            'financial_total_addendum_amount_conflicting_current_amounts' => $result->conflictingCurrentAmounts,
        ];

        foreach ($instrumentNumbersByWarning as $warning => $instrumentNumbers) {
            if ($instrumentNumbers !== []) {
                $this->logger->warning($warning, ['instrument_numbers' => $instrumentNumbers]);
            }
        }

        return new GetTotalAddendumAmountOutputDTO(
            forces: array_column($input->forces, 'value'),
            excludedSharedInstruments: $result->excludedSharedInstruments,
            excludedSharedAddendumAmount: $result->excludedSharedAddendumAmount,
            totalAddendumAmount: $result->totalAddendumAmount,
            totalPositiveVariation: $result->totalPositiveVariation,
            totalNegativeVariation: $result->totalNegativeVariation,
            partialCoverage: $result->hasPartialCoverage(),
            linkedInstruments: count($selection->linked),
            includedInstruments: $result->includedInstruments(),
            instrumentsWithPositiveVariation: $result->instrumentsWithPositiveVariation,
            instrumentsWithNegativeVariation: $result->instrumentsWithNegativeVariation,
            instrumentsWithoutVariation: $result->instrumentsWithoutVariation,
            missingInstruments: count($result->missingInstruments),
            invalidInitialAmounts: count($result->invalidInitialAmounts),
            invalidCurrentAmounts: count($result->invalidCurrentAmounts),
            conflictingInitialAmounts: count($result->conflictingInitialAmounts),
            conflictingCurrentAmounts: count($result->conflictingCurrentAmounts),
        );
    }
}
