<?php

declare(strict_types=1);

namespace App\Financial\Domain\ValueObject;

use App\BuildPanel\Domain\Enum\ForceEnum;

final readonly class InstrumentSelectionValueObject
{
    /**
     * @param  array<array-key, bool>  $linked  True when only some associated forces were selected.
     * @param  list<string>  $unknownForceInstruments
     */
    private function __construct(public array $linked, public array $unknownForceInstruments) {}

    /**
     * @param  list<array{instrument: string|null, force: mixed}>  $operationalInstruments
     * @param  list<ForceEnum>  $forces
     */
    public static function from(array $operationalInstruments, array $forces): self
    {
        $associations = [];
        $unknown = [];
        foreach ($operationalInstruments as $row) {
            $instrument = InstrumentAmountIndexValueObject::normalizeInstrument($row['instrument']);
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

        return new self($linked, array_values($unknown));
    }
}
