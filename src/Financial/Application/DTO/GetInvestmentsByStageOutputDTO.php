<?php

declare(strict_types=1);

namespace App\Financial\Application\DTO;

final readonly class GetInvestmentsByStageOutputDTO
{
    /** @param array<string,array<string,string>> $stages */
    public function __construct(
        public array $stages
    ) {}
}
