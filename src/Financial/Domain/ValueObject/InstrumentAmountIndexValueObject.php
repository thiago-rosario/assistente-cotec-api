<?php

declare(strict_types=1);

namespace App\Financial\Domain\ValueObject;

final class InstrumentAmountIndexValueObject
{
    /**
     * @param  list<array{instrument: string|null, paidAmount?: mixed, initialAmount?: mixed, currentAmount?: mixed}>  $financialInstruments
     * @param  array<array-key, mixed>  $linkedInstruments
     * @param  'initialAmount'|'currentAmount'|'paidAmount'  $key
     * @return array<array-key, array{amount: MonetaryAmountValueObject|null, invalid: bool, conflicting: bool}>
     */
    public static function build(array $financialInstruments, array $linkedInstruments, string $key): array
    {
        $entries = [];

        foreach ($financialInstruments as $record) {
            $instrument = self::normalizeInstrument($record['instrument']);

            if (! isset($linkedInstruments[$instrument]) || ! ctype_digit($instrument)) {
                continue;
            }

            $amount = MonetaryAmountValueObject::from($record[$key] ?? null);
            $entry = $entries[$instrument] ?? ['amount' => null, 'invalid' => false, 'conflicting' => false];

            if ($amount === null) {
                $entry['invalid'] = true;
            } elseif ($entry['amount'] === null) {
                $entry['amount'] = $amount;
            } elseif (! $entry['amount']->equals($amount)) {
                $entry['conflicting'] = true;
            }

            $entries[$instrument] = $entry;
        }

        return $entries;
    }

    public static function normalizeInstrument(?string $instrument): string
    {
        return preg_replace('/[\s.\p{Pd}]+/u', '', $instrument ?? '') ?? '';
    }
}
