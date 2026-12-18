<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\DTO;

readonly class GetWorksInputDTO
{
    /** @param array{stage?:string,contract?:string,municipality?:string,territory?:string,force?:string,build_status?:string} $filters */
    public function __construct(
        public ?string $search = null,
        public array $filters = [],
        public int $page = 1,
        public int $perPage = 24,
        public string $sortBy = 'item',
        public string $sortDirection = 'asc',
        public bool $includeFilterOptions = false,
    ) {}
}
