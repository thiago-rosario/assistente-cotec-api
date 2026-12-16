<?php

declare(strict_types=1);

namespace App\Financial\Application\DTO;

readonly class GetTotalAddendumAmountOutputDTO
{
    /** @param list<string> $forces */
    public function __construct(
        public array $forces,
        public int $excludedSharedInstruments,
        public string $excludedSharedAddendumAmount,
        public string $totalAddendumAmount,
        public string $totalPositiveVariation,
        public string $totalNegativeVariation,
        public bool $partialCoverage,
        public int $linkedInstruments,
        public int $includedInstruments,
        public int $instrumentsWithPositiveVariation,
        public int $instrumentsWithNegativeVariation,
        public int $instrumentsWithoutVariation,
        public int $missingInstruments,
        public int $invalidInitialAmounts,
        public int $invalidCurrentAmounts,
        public int $conflictingInitialAmounts,
        public int $conflictingCurrentAmounts,
    ) {}
}
