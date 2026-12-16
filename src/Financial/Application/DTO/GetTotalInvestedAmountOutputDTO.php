<?php

declare(strict_types=1);

namespace App\Financial\Application\DTO;

readonly class GetTotalInvestedAmountOutputDTO
{
    public function __construct(
        public string $totalInvestedAmount,
        public bool $partialCoverage,
        public int $linkedInstruments,
        public int $includedInstruments,
        public int $missingInstruments,
        public int $invalidPaidAmounts,
        public int $conflictingPaidAmounts,
    ) {}
}
