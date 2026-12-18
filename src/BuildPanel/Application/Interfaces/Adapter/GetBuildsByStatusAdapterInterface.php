<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Interfaces\Adapter;

use App\BuildPanel\Application\DTO\GetBuildsByStatusOutputDTO;
use App\Financial\Application\DTO\ForceFilterInputDTO;

interface GetBuildsByStatusAdapterInterface
{
    /** @param array{force?: list<string>} $data */
    public function fromArray(array $data): ForceFilterInputDTO;

    public function toArray(GetBuildsByStatusOutputDTO $dto): array;
}
