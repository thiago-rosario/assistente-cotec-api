<?php

declare(strict_types=1);

namespace App\Financial\Domain\Service;

use App\Financial\Application\Interfaces\Service\TotalInitialAmountCalculatorServiceInterface;
use App\Financial\Domain\ValueObject\InstrumentAmountIndex;
use App\Financial\Domain\ValueObject\InstrumentSelection;
use App\Financial\Domain\ValueObject\MonetaryAmount;
use App\Financial\Domain\ValueObject\TotalInitialAmount;

class TotalInitialAmountCalculatorService implements TotalInitialAmountCalculatorServiceInterface
{
    public function calculate(array $operationalInstruments, array $financialInstruments, array $forces): TotalInitialAmount
    {
        $selection = InstrumentSelection::from($operationalInstruments, $forces);
        $linked = $selection->linked;
        $amounts = InstrumentAmountIndex::build($financialInstruments, $linked, 'initialAmount');
        $total = MonetaryAmount::zero();
        $excluded = MonetaryAmount::zero();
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

        return new TotalInitialAmount(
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
