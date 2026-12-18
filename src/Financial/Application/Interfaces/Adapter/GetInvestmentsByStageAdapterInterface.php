<?php

declare(strict_types=1);

namespace App\Financial\Application\Interfaces\Adapter;

use App\Financial\Application\DTO\ForceFilterInputDTO;
use App\Financial\Application\DTO\GetInvestmentsByStageOutputDTO;

interface GetInvestmentsByStageAdapterInterface
{
    /** @param array{force?: list<string>} $data */
    public function fromArray(array $data): ForceFilterInputDTO;

    public function toArray(GetInvestmentsByStageOutputDTO $dto): array;
}
