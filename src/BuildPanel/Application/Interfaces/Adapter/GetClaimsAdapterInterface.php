<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Interfaces\Adapter;

use App\BuildPanel\Application\DTO\GetClaimsInputDTO;
use App\BuildPanel\Application\DTO\GetClaimsOutputDTO;

interface GetClaimsAdapterInterface
{
    /** @param array<string,mixed> $data */
    public function fromArray(array $data): GetClaimsInputDTO;

    /** @return array{claims:array,pagination:array,filter_options?:array} */
    public function toArray(GetClaimsOutputDTO $dto): array;
}
