<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Adapter;

use App\BuildPanel\Application\DTO\GetBuildsByStatusOutputDTO;
use App\BuildPanel\Application\Interfaces\Adapter\GetBuildsByStatusAdapterInterface;
use App\BuildPanel\Domain\Enum\ForceEnum;
use App\Financial\Application\DTO\ForceFilterInputDTO;

class GetBuildsByStatusAdapter implements GetBuildsByStatusAdapterInterface
{
    /** @param array{force?: list<string>} $data */
    public function fromArray(array $data): ForceFilterInputDTO
    {
        return new ForceFilterInputDTO(array_map(ForceEnum::from(...), $data['force'] ?? []));
    }

    public function toArray(GetBuildsByStatusOutputDTO $dto): array
    {
        return ['total_builds' => $dto->totalBuilds, 'statuses' => $dto->statuses];
    }
}
