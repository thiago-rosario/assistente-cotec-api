<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\DTO;

readonly class GetClaimsInputDTO
{
    /** @param array{municipality?:string,force?:string,typology?:string,inspection?:string,land_status?:string,land_regularization?:string,environmental?:string} $filters */
    public function __construct(
        public ?string $search = null,
        public array $filters = [],
        public int $page = 1,
        public int $perPage = 24,
        public string $sortBy = 'municipality',
        public string $sortDirection = 'asc',
        public bool $includeFilterOptions = false,
    ) {}
}
