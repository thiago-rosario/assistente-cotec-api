<?php

declare(strict_types=1);

namespace App\Financial\Domain\ValueObject;

final readonly class TotalInvestedAmount
{
    /**
     * @param  list<string>  $missingInstruments
     * @param  list<string>  $invalidPaidAmounts
     * @param  list<string>  $conflictingPaidAmounts
     */
    public function __construct(
        public string $totalInvestedAmount,
        public int $linkedInstruments,
        public int $includedInstruments,
        public array $missingInstruments,
        public array $invalidPaidAmounts,
        public array $conflictingPaidAmounts,
    ) {}
}
