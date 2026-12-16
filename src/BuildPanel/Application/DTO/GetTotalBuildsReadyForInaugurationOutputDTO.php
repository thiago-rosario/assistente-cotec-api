<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\DTO;

readonly class GetTotalBuildsReadyForInaugurationOutputDTO
{
    public function __construct(
        public int $totalBuildsReadyForInauguration,
    ) {}
}
