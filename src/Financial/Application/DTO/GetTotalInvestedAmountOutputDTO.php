<?php

declare(strict_types=1);

namespace App\Financial\Application\DTO;

readonly class GetTotalInvestedAmountOutputDTO
{
    /** @param list<string> $forces */
    public function __construct(
        public array $forces,
        public string $totalInvestedAmount,
        public bool $partialCoverage,
        public int $linkedInstruments,
        public int $includedInstruments,
        public int $missingInstruments,
        public int $excludedSharedInstruments,
        public string $excludedSharedInvestedAmount,
        public int $invalidPaidAmounts,
        public int $conflictingPaidAmounts,
    ) {}
}
