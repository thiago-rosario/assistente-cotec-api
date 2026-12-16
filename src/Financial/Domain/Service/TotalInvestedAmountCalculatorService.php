<?php

declare(strict_types=1);

namespace App\Financial\Domain\Service;

use App\Financial\Application\Interfaces\Service\TotalInvestedAmountCalculatorServiceInterface;
use App\Financial\Domain\ValueObject\InstrumentAmountIndex;
use App\Financial\Domain\ValueObject\MonetaryAmount;
use App\Financial\Domain\ValueObject\TotalInvestedAmount;

final class TotalInvestedAmountCalculatorService implements TotalInvestedAmountCalculatorServiceInterface
{
    public function calculate(array $operationalInstruments, array $financialInstruments): TotalInvestedAmount
    {
        $linkedInstruments = $this->indexLinkedInstruments($operationalInstruments);
        $payments = InstrumentAmountIndex::build($financialInstruments, $linkedInstruments, 'paidAmount');

        $total = MonetaryAmount::zero();
        $included = 0;
        $missing = [];
        $invalid = [];
        $conflicting = [];

        foreach ($linkedInstruments as $instrument) {
            $payment = $payments[$instrument] ?? null;

            if ($payment === null) {
                $missing[] = $instrument;

                continue;
            }

            if ($payment['invalid']) {
                $invalid[] = $instrument;
            }

            if ($payment['conflicting']) {
                $conflicting[] = $instrument;
            }

            if (! $payment['invalid'] && ! $payment['conflicting'] && $payment['amount'] !== null) {
                $total = $total->plus($payment['amount']);
                $included++;
            }
        }

        return new TotalInvestedAmount(
            totalInvestedAmount: $total->toDecimal(),
            linkedInstruments: count($linkedInstruments),
            includedInstruments: $included,
            missingInstruments: $missing,
            invalidPaidAmounts: $invalid,
            conflictingPaidAmounts: $conflicting,
        );
    }

    /**
     * @param  list<string|null>  $instruments
     * @return array<array-key, string>
     */
    private function indexLinkedInstruments(array $instruments): array
    {
        $linkedInstruments = [];

        foreach ($instruments as $instrument) {
            $instrument = InstrumentAmountIndex::normalizeInstrument($instrument);

            if ($instrument !== '') {
                $linkedInstruments[$instrument] = $instrument;
            }
        }

        return $linkedInstruments;
    }
}
