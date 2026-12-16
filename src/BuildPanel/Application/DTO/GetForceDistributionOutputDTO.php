<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\DTO;

readonly class GetForceDistributionOutputDTO
{
    /** @param list<array{force:string,totalClaims:int,estimatedAmount:?string,investedAmount:?string}> $forces */
    public function __construct(
        public array $forces
    ) {}
}
