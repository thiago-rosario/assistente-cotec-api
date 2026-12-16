<?php

declare(strict_types=1);

namespace App\Financial\Application\DTO;

readonly class GetTotalCurrentAmountOutputDTO
{
    /** @param list<string> $forces */
    public function __construct(
        public array $forces,
        public string $totalCurrentAmount,
        public bool $partialCoverage,
        public int $linkedInstruments,
        public int $includedInstruments,
        public int $missingInstruments,
        public int $excludedSharedInstruments,
        public string $excludedSharedCurrentAmount,
        public int $invalidCurrentAmounts,
        public int $conflictingCurrentAmounts,
    ) {}
}
