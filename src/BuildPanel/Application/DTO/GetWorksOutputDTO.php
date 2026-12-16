<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\DTO;

readonly class GetWorksOutputDTO
{
    /**
     * @param  list<array{item:?int,contract:?string,sei_bidding:?string,municipality:?string,force:?string,build_status:?string,current_amount:?string,paid_amount:?string,balance:?string}>  $works
     * @param  list<array{municipality:string,totalWorks:int}>  $municipalities
     * @param  array<string,list<string>>|null  $filterOptions
     */
    public function __construct(
        public array $works,
        public array $municipalities,
        public int $currentPage,
        public int $perPage,
        public int $total,
        public int $lastPage,
        public ?array $filterOptions,
    ) {}
}
