<?php

declare(strict_types=1);

namespace App\Financial\Application\DTO;

readonly class GetTotalInitialAmountOutputDTO
{
    /** @param list<string> $forces */
    public function __construct(
        public array $forces,
        public int $excludedSharedInstruments,
        public string $excludedSharedInitialAmount,
        public string $totalInitialAmount,
        public bool $partialCoverage,
        public int $linkedInstruments,
        public int $includedInstruments,
        public int $missingInstruments,
        public int $invalidInitialAmounts,
        public int $conflictingInitialAmounts,
    ){}
}
