<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\DTO;

final readonly class GetBuildsByStatusOutputDTO
{
    /** @param list<array{status:string,total:int,percentage:float}> $statuses */
    public function __construct(
        public int $totalBuilds,
        public array $statuses
    ) {}
}
