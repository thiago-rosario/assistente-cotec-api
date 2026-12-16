<?php

declare(strict_types=1);

namespace App\Financial\Application\DTO;

readonly class GetContractValuesComparisonOutputDTO
{
    /** @param list<array{contract:string,initialAmount:?string,currentAmount:?string}> $contracts */

    public function __construct(
        public array $contracts
    ){}
}
