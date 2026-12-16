<?php

declare(strict_types=1);

namespace App\Financial\Domain\Service;

use App\BuildPanel\Domain\Enum\ForceEnum;
use App\Financial\Application\Interfaces\Service\TotalInitialAmountCalculatorServiceInterface;
use App\Financial\Domain\ValueObject\InstrumentAmountIndex;
use App\Financial\Domain\ValueObject\MonetaryAmount;
use App\Financial\Domain\ValueObject\TotalInitialAmount;

class TotalInitialAmountCalculatorService implements TotalInitialAmountCalculatorServiceInterface
{
    public function calculate(array $operationalInstruments, array $financialInstruments, array $forces): TotalInitialAmount
    {
        $associations = [];
        $unknown = [];
        foreach ($operationalInstruments as $row) {
            $instrument = InstrumentAmountIndex::normalizeInstrument($row['instrument']);
            if ($instrument === '') {
                continue;
            }

            $force = is_string($row['force']) ? ForceEnum::tryFrom(ForceEnum::normalize($row['force'])) : null;
            if ($force === null) {
                $unknown[$instrument] = $instrument;
            }
            $associations[$instrument][$force?->value ?? ''] = true;
        }

        $selected = array_fill_keys(array_column($forces, 'value'), true);
        $linked = [];
        foreach ($associations as $instrument => $associated) {
            if ($selected !== [] && ! array_intersect_key($associated, $selected)) {
                continue;
            }

            $linked[$instrument] = $selected !== [] && array_diff_key($associated, $selected) !== [];
        }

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
            unknownForceInstruments: array_values($unknown),
        );
    }
}
