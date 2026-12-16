<?php

declare(strict_types=1);

namespace App\Financial\Domain\Service;

use App\Financial\Application\Interfaces\Service\TotalInvestedAmountCalculatorServiceInterface;
use App\Financial\Domain\ValueObject\PaidAmount;
use App\Financial\Domain\ValueObject\TotalInvestedAmount;

final class TotalInvestedAmountCalculatorService implements TotalInvestedAmountCalculatorServiceInterface
{
    public function calculate(array $operationalInstruments, array $financialInstruments): TotalInvestedAmount
    {
        $linkedInstruments = $this->indexLinkedInstruments($operationalInstruments);
        $payments = $this->indexPayments($financialInstruments, $linkedInstruments);

        $total = PaidAmount::zero();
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
            $instrument = $this->normalizeInstrument($instrument);

            if ($instrument !== '') {
                $linkedInstruments[$instrument] = $instrument;
            }
        }

        return $linkedInstruments;
    }

    /**
     * @param  list<array{instrument: string|null, paidAmount: mixed}>  $financialInstruments
     * @param  array<array-key, string>  $linkedInstruments
     * @return array<array-key, array{amount: PaidAmount|null, invalid: bool, conflicting: bool}>
     */
    private function indexPayments(array $financialInstruments, array $linkedInstruments): array
    {
        $payments = [];

        foreach ($financialInstruments as $record) {
            $instrument = $this->normalizeInstrument($record['instrument']);

            if (! isset($linkedInstruments[$instrument]) || ! ctype_digit($instrument)) {
                continue;
            }

            $amount = PaidAmount::from($record['paidAmount']);
            $payment = $payments[$instrument] ?? ['amount' => null, 'invalid' => false, 'conflicting' => false];

            if ($amount === null) {
                $payment['invalid'] = true;
            } elseif ($payment['amount'] === null) {
                $payment['amount'] = $amount;
            } elseif (! $payment['amount']->equals($amount)) {
                $payment['conflicting'] = true;
            }

            $payments[$instrument] = $payment;
        }

        return $payments;
    }

    private function normalizeInstrument(?string $instrument): string
    {
        return preg_replace('/[\s.\p{Pd}]+/u', '', $instrument ?? '') ?? '';
    }
}
