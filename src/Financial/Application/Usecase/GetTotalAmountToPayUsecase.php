<?php

declare(strict_types=1);

namespace App\Financial\Application\Usecase;

use App\BuildPanel\Domain\Repository\TechnicalNotebookRepositoryInterface;
use App\Financial\Application\DTO\ForceFilterInputDTO;
use App\Financial\Application\DTO\GetTotalAmountToPayOutputDTO;
use App\Financial\Application\Interfaces\Usecase\GetTotalAmountToPayUsecaseInterface;
use App\Financial\Domain\Repository\FinancialInstrumentRepositoryInterface;
use App\Financial\Domain\ValueObject\InstrumentAmountTotalValueObject;
use App\Financial\Domain\ValueObject\InstrumentSelectionValueObject;
use Psr\Log\LoggerInterface;

class GetTotalAmountToPayUsecase implements GetTotalAmountToPayUsecaseInterface
{
    public function __construct(
        private readonly TechnicalNotebookRepositoryInterface $technicalNotebookRepository,
        private readonly FinancialInstrumentRepositoryInterface $financialInstrumentRepository,
        private readonly LoggerInterface $logger,
    ) {}

    public function __invoke(ForceFilterInputDTO $input): GetTotalAmountToPayOutputDTO
    {
        $selection = InstrumentSelectionValueObject::from($this->technicalNotebookRepository->fiplanInstrumentsWithForces(), $input->forces);
        $financialInstruments = $this->financialInstrumentRepository->currentAndPaidAmounts();
        $result = InstrumentAmountTotalValueObject::toPay($selection, $financialInstruments);

        $instrumentNumbersByWarning = [
            'financial_total_amount_to_pay_unknown_forces' => $selection->unknownForceInstruments,
            'financial_total_amount_to_pay_missing_instruments' => $result->missingInstruments,
            'financial_total_amount_to_pay_invalid_current_amounts' => $result->invalidCurrentAmounts,
            'financial_total_amount_to_pay_invalid_paid_amounts' => $result->invalidPaidAmounts,
            'financial_total_amount_to_pay_conflicting_current_amounts' => $result->conflictingCurrentAmounts,
            'financial_total_amount_to_pay_conflicting_paid_amounts' => $result->conflictingPaidAmounts,
        ];

        foreach ($instrumentNumbersByWarning as $warning => $instrumentNumbers) {
            if ($instrumentNumbers !== []) {
                $this->logger->warning($warning, ['instrument_numbers' => $instrumentNumbers]);
            }
        }

        return new GetTotalAmountToPayOutputDTO(
            forces: array_column($input->forces, 'value'),
            totalAmountToPay: $result->total,
            partialCoverage: $result->hasPartialCoverage(),
            linkedInstruments: count($selection->linked),
            includedInstruments: $result->includedInstruments,
            missingInstruments: count($result->missingInstruments),
            excludedSharedInstruments: $result->excludedSharedInstruments,
            excludedSharedAmountToPay: $result->excludedSharedAmount,
            instrumentsWithNegativeBalance: $result->instrumentsWithNegativeBalance,
            invalidCurrentAmounts: count($result->invalidCurrentAmounts),
            invalidPaidAmounts: count($result->invalidPaidAmounts),
            conflictingCurrentAmounts: count($result->conflictingCurrentAmounts),
            conflictingPaidAmounts: count($result->conflictingPaidAmounts),
        );
    }
}
