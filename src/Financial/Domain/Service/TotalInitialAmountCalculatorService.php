<?php

declare(strict_types=1);

namespace App\Financial\Domain\Service;

use App\Financial\Application\Interfaces\Service\TotalInitialAmountCalculatorServiceInterface;
use App\Financial\Domain\ValueObject\InstrumentAmountIndexValueObject;
use App\Financial\Domain\ValueObject\InstrumentSelectionValueObject;
use App\Financial\Domain\ValueObject\MonetaryAmountValueObject;
use App\Financial\Domain\ValueObject\TotalInitialAmountValueObject;

class TotalInitialAmountCalculatorService implements TotalInitialAmountCalculatorServiceInterface
{
    public function calculate(array $operationalInstruments, array $financialInstruments, array $forces): TotalInitialAmountValueObject
    {
        $selection = InstrumentSelectionValueObject::from($operationalInstruments, $forces);
        $linked = $selection->linked;
        $amounts = InstrumentAmountIndexValueObject::build($financialInstruments, $linked, 'initialAmount');
        $total = MonetaryAmountValueObject::zero();
        $excluded = MonetaryAmountValueObject::zero();
        $included = $shared = 0;
        $missing = $invalid = $conflicting = [];

        foreach ($linked as $instrument => $partiallySelected) {
            if ($partiallySelected) {
                $shared++;
            }

            $entry = $amounts[$instrument] ?? null;
            if ($entry === null) {
                $missing[] = (string) $instrument;

                continue;
            }
            if ($entry['invalid']) {
                $invalid[] = (string) $instrument;
            }
            if ($entry['conflicting']) {
                $conflicting[] = (string) $instrument;
            }
            if ($entry['invalid'] || $entry['conflicting'] || $entry['amount'] === null) {
                continue;
            }

            if ($partiallySelected) {
                $excluded = $excluded->plus($entry['amount']);
            } else {
                $total = $total->plus($entry['amount']);
                $included++;
            }
        }

        return new TotalInitialAmountValueObject(
            totalInitialAmount: $total->toDecimal(),
            linkedInstruments: count($linked),
            includedInstruments: $included,
            missingInstruments: $missing,
            invalidInitialAmounts: $invalid,
            conflictingInitialAmounts: $conflicting,
            excludedSharedInstruments: $shared,
            excludedSharedInitialAmount: $excluded->toDecimal(),
            unknownForceInstruments: $selection->unknownForceInstruments,
        );
    }
}
