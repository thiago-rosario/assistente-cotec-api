<?php

declare(strict_types=1);

namespace App\Financial\Domain\ValueObject;

final readonly class InstrumentAmountTotalValueObject
{
    /**
     * @param  list<string>  $missingInstruments
     * @param  list<string>  $invalidPaidAmounts
     * @param  list<string>  $invalidCurrentAmounts
     * @param  list<string>  $conflictingPaidAmounts
     * @param  list<string>  $conflictingCurrentAmounts
     */
    private function __construct(
        public string $total,
        public int $includedInstruments,
        public int $excludedSharedInstruments,
        public string $excludedSharedAmount,
        public int $instrumentsWithNegativeBalance,
        public array $missingInstruments,
        public array $invalidPaidAmounts,
        public array $invalidCurrentAmounts,
        public array $conflictingPaidAmounts,
        public array $conflictingCurrentAmounts,
    ) {}

    /** @param list<array{instrument:?string,paidAmount:mixed}> $records */
    public static function paid(InstrumentSelectionValueObject $selection, array $records): self
    {
        return self::aggregate($selection, paid: InstrumentAmountIndexValueObject::build($records, $selection->linked, 'paidAmount'));
    }

    /** @param list<array{instrument:?string,currentAmount:mixed}> $records */
    public static function current(InstrumentSelectionValueObject $selection, array $records): self
    {
        return self::aggregate($selection, current: InstrumentAmountIndexValueObject::build($records, $selection->linked, 'currentAmount'));
    }

    /** @param list<array{instrument:?string,currentAmount:mixed,paidAmount:mixed}> $records */
    public static function toPay(InstrumentSelectionValueObject $selection, array $records): self
    {
        return self::aggregate(
            $selection,
            current: InstrumentAmountIndexValueObject::build($records, $selection->linked, 'currentAmount'),
            paid: InstrumentAmountIndexValueObject::build($records, $selection->linked, 'paidAmount'),
        );
    }

    /**
     * @param  array<array-key,array{amount:?MonetaryAmountValueObject,invalid:bool,conflicting:bool}>|null  $current
     * @param  array<array-key,array{amount:?MonetaryAmountValueObject,invalid:bool,conflicting:bool}>|null  $paid
     */
    private static function aggregate(InstrumentSelectionValueObject $selection, ?array $current = null, ?array $paid = null): self
    {
        $calculatingBalance = $current !== null && $paid !== null;
        $total = $excluded = MonetaryAmountValueObject::zero();
        $included = $shared = $negative = 0;
        $missing = $invalidPaid = $invalidCurrent = $conflictingPaid = $conflictingCurrent = [];

        foreach ($selection->linked as $instrument => $partiallySelected) {
            if ($partiallySelected) {
                $shared++;
            }

            $contract = $current[$instrument] ?? null;
            $payment = $paid[$instrument] ?? null;
            if (($current !== null && $contract === null) || ($paid !== null && $payment === null)) {
                $missing[] = (string) $instrument;

                continue;
            }

            if ($contract['invalid'] ?? false) {
                $invalidCurrent[] = (string) $instrument;
            }
            if ($payment['invalid'] ?? false) {
                $invalidPaid[] = (string) $instrument;
            }
            if ($contract['conflicting'] ?? false) {
                $conflictingCurrent[] = (string) $instrument;
            }
            if ($payment['conflicting'] ?? false) {
                $conflictingPaid[] = (string) $instrument;
            }
            if (($contract && ($contract['invalid'] || $contract['conflicting']))
                || ($payment && ($payment['invalid'] || $payment['conflicting']))) {
                continue;
            }

            $amount = $calculatingBalance
                ? $contract['amount']->minus($payment['amount'])
                : ($contract['amount'] ?? $payment['amount']);

            if ($partiallySelected) {
                $excluded = $excluded->plus($amount);

                continue;
            }

            if ($calculatingBalance && $amount->sign() < 0) {
                $negative++;
            }
            $total = $total->plus($amount);
            $included++;
        }

        return new self(
            total: $total->toDecimal(),
            includedInstruments: $included,
            excludedSharedInstruments: $shared,
            excludedSharedAmount: $excluded->toDecimal(),
            instrumentsWithNegativeBalance: $negative,
            missingInstruments: $missing,
            invalidPaidAmounts: $invalidPaid,
            invalidCurrentAmounts: $invalidCurrent,
            conflictingPaidAmounts: $conflictingPaid,
            conflictingCurrentAmounts: $conflictingCurrent,
        );
    }

    public function hasPartialCoverage(): bool
    {
        return $this->missingInstruments !== [] || $this->invalidPaidAmounts !== [] || $this->invalidCurrentAmounts !== []
            || $this->conflictingPaidAmounts !== [] || $this->conflictingCurrentAmounts !== [];
    }
}
