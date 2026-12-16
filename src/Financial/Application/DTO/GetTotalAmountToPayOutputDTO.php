<?php

declare(strict_types=1);

namespace App\Financial\Application\DTO;

readonly class GetTotalAmountToPayOutputDTO
{
    /** @param list<string> $forces */
    public function __construct(
        public array $forces,
        public string $totalAmountToPay,
        public bool $partialCoverage,
        public int $linkedInstruments,
        public int $includedInstruments,
        public int $missingInstruments,
        public int $excludedSharedInstruments,
        public string $excludedSharedAmountToPay,
        public int $instrumentsWithNegativeBalance,
        public int $invalidCurrentAmounts,
        public int $invalidPaidAmounts,
        public int $conflictingCurrentAmounts,
        public int $conflictingPaidAmounts,
    ) {}
}
