<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Interfaces\Adapter;

use App\BuildPanel\Application\DTO\GetWorksInputDTO;
use App\BuildPanel\Application\DTO\GetWorksOutputDTO;

interface GetWorksAdapterInterface
{
    /** @param array<string,mixed> $data */
    public function fromArray(array $data): GetWorksInputDTO;

    /** @return array{works:array,municipalities:array,pagination:array,filter_options?:array} */
    public function toArray(GetWorksOutputDTO $dto): array;
}
