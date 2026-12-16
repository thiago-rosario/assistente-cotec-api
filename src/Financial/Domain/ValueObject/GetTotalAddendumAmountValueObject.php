<?php

declare(strict_types=1);

namespace App\Financial\Domain\ValueObject;

/**
 * RN-008: o valor total aditivado representa a variação contratual líquida no FIPLAN.
 * Pode incluir alterações financeiras além dos termos aditivos formalizados.
 */
final readonly class GetTotalAddendumAmountValueObject
{
    /**
     * @param  list<string>  $missingInstruments
     * @param  list<string>  $invalidInitialAmounts
     * @param  list<string>  $invalidCurrentAmounts
     * @param  list<string>  $conflictingInitialAmounts
     * @param  list<string>  $conflictingCurrentAmounts
     */
    private function __construct(
        public string $totalAddendumAmount,
        public string $totalPositiveVariation,
        public string $totalNegativeVariation,
        public int $instrumentsWithPositiveVariation,
        public int $instrumentsWithNegativeVariation,
        public int $instrumentsWithoutVariation,
        public array $missingInstruments,
        public array $invalidInitialAmounts,
        public array $invalidCurrentAmounts,
        public array $conflictingInitialAmounts,
        public array $conflictingCurrentAmounts,
        public int $excludedSharedInstruments,
        public string $excludedSharedAddendumAmount,
    ) {}

    /** @param list<array{instrument: string|null, initialAmount: mixed, currentAmount: mixed}> $records */
    public static function calculate(InstrumentSelectionValueObject $selection, array $records): self
    {
        $initialAmounts = InstrumentAmountIndexValueObject::build($records, $selection->linked, 'initialAmount');
        $currentAmounts = InstrumentAmountIndexValueObject::build($records, $selection->linked, 'currentAmount');
        $positive = $negative = $excluded = MonetaryAmountValueObject::zero();
        $increases = $reductions = $unchanged = $shared = 0;
        $missing = $invalidInitial = $invalidCurrent = $conflictingInitial = $conflictingCurrent = [];

        foreach ($selection->linked as $instrument => $partiallySelected) {
            if ($partiallySelected) {
                $shared++;
            }

            if (! isset($initialAmounts[$instrument], $currentAmounts[$instrument])) {
                $missing[] = (string) $instrument;

                continue;
            }

            $initial = $initialAmounts[$instrument];
            $current = $currentAmounts[$instrument];
            if ($initial['invalid']) {
                $invalidInitial[] = (string) $instrument;
            }
            if ($current['invalid']) {
                $invalidCurrent[] = (string) $instrument;
            }
            if ($initial['conflicting']) {
                $conflictingInitial[] = (string) $instrument;
            }
            if ($current['conflicting']) {
                $conflictingCurrent[] = (string) $instrument;
            }
            if ($initial['invalid'] || $current['invalid'] || $initial['conflicting'] || $current['conflicting']) {
                continue;
            }

            $variation = $current['amount']->minus($initial['amount']);
            if ($partiallySelected) {
                $excluded = $excluded->plus($variation);

                continue;
            }

            $sign = $variation->sign();
            if ($sign > 0) {
                $positive = $positive->plus($variation);
                $increases++;
            } elseif ($sign < 0) {
                $negative = $negative->plus($variation);
                $reductions++;
            } else {
                $unchanged++;
            }
        }

        return new self(
            totalAddendumAmount: $positive->plus($negative)->toDecimal(),
            totalPositiveVariation: $positive->toDecimal(),
            totalNegativeVariation: $negative->toDecimal(),
            instrumentsWithPositiveVariation: $increases,
            instrumentsWithNegativeVariation: $reductions,
            instrumentsWithoutVariation: $unchanged,
            missingInstruments: $missing,
            invalidInitialAmounts: $invalidInitial,
            invalidCurrentAmounts: $invalidCurrent,
            conflictingInitialAmounts: $conflictingInitial,
            conflictingCurrentAmounts: $conflictingCurrent,
            excludedSharedInstruments: $shared,
            excludedSharedAddendumAmount: $excluded->toDecimal(),
        );
    }

    public function includedInstruments(): int
    {
        return $this->instrumentsWithPositiveVariation + $this->instrumentsWithNegativeVariation + $this->instrumentsWithoutVariation;
    }

    public function hasPartialCoverage(): bool
    {
        return $this->missingInstruments !== [] || $this->invalidInitialAmounts !== [] || $this->invalidCurrentAmounts !== []
            || $this->conflictingInitialAmounts !== [] || $this->conflictingCurrentAmounts !== [];
    }
}
