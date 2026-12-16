<?php

declare(strict_types=1);

namespace App\Financial\Domain\ValueObject;

final readonly class TotalInitialAmountValueObject
{
    /**
     * @param  list<string>  $unknownForceInstruments
     * @param  list<string>  $missingInstruments
     * @param  list<string>  $invalidInitialAmounts
     * @param  list<string>  $conflictingInitialAmounts
     */
    public function __construct(
        public string $totalInitialAmount,
        public int $linkedInstruments,
        public int $includedInstruments,
        public array $missingInstruments,
        public array $invalidInitialAmounts,
        public array $conflictingInitialAmounts,
        public int $excludedSharedInstruments,
        public string $excludedSharedInitialAmount,
        public array $unknownForceInstruments,
    ) {}
}
