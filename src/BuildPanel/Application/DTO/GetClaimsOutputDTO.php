<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\DTO;

readonly class GetClaimsOutputDTO
{
    /**
     * @param  list<array{sheet_row:int,municipality:?string,force:?string,typology:?string,typology_observation:?string,inspection:?string,land_status:?string,land_regularization:?string,environmental:?string,sei_process:?string,sei_report:?string,estimated_amount:?string}>  $claims
     * @param  array<string,list<string>>|null  $filterOptions
     */
    public function __construct(
        public array $claims,
        public int $currentPage,
        public int $perPage,
        public int $total,
        public int $lastPage,
        public ?array $filterOptions,
    ) {}
}
