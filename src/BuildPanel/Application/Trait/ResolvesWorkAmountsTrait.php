<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Trait;

use App\Financial\Domain\ValueObject\InstrumentAmountIndexValueObject;
use App\Financial\Domain\ValueObject\MonetaryAmountValueObject;

trait ResolvesWorkAmountsTrait
{
    /**
     * @param  list<array{instrument:?string,currentAmount:mixed,paidAmount:mixed}>  $records
     * @param  array<array-key,int>  $links
     * @return array<array-key,array{current_amount:?string,paid_amount:?string,balance:?string}>
     */
    private function amountsByInstrument(array $records, array $links): array
    {
        $current = InstrumentAmountIndexValueObject::build($records, $links, 'currentAmount');
        $paid = InstrumentAmountIndexValueObject::build($records, $links, 'paidAmount');
        $amounts = [];
        $warnings = [];

        foreach ($links as $instrument => $count) {
            $number = (string) $instrument;
            if ($count > 1) {
                $warnings['shared_instruments'][] = $number;

                continue;
            }
            if (! isset($current[$instrument])) {
                $warnings['missing_instruments'][] = $number;

                continue;
            }

            $contract = $this->individualAmount($current[$instrument], 'current', $number, $warnings);
            $payment = $this->individualAmount($paid[$instrument], 'paid', $number, $warnings);
            $balance = $payment === null ? null : $contract?->minus($payment);
            if ($balance !== null && $balance->sign() < 0) {
                $warnings['negative_balances'][] = $number;
            }

            $amounts[$instrument] = [
                'current_amount' => $contract?->toDecimal(),
                'paid_amount' => $payment?->toDecimal(),
                'balance' => $balance?->toDecimal(),
            ];
        }

        foreach ($warnings as $reason => $numbers) {
            $this->logger->warning('works_'.$reason, ['instrument_numbers' => $numbers]);
        }

        return $amounts;
    }

    /**
     * @param  array{amount:?MonetaryAmountValueObject,invalid:bool,conflicting:bool}  $entry
     * @param  array<string,list<string>>  $warnings
     */
    private function individualAmount(array $entry, string $metric, string $number, array &$warnings): ?MonetaryAmountValueObject
    {
        foreach (['invalid', 'conflicting'] as $issue) {
            if ($entry[$issue]) {
                $warnings["{$issue}_{$metric}_amounts"][] = $number;
            }
        }

        return $entry['invalid'] || $entry['conflicting'] ? null : $entry['amount'];
    }
}
