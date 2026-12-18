<?php

declare(strict_types=1);

namespace App\Financial\Application\Interfaces\Usecase;

use App\Financial\Application\DTO\ForceFilterInputDTO;
use App\Financial\Application\DTO\GetInvestmentsByStageOutputDTO;

interface GetInvestmentsByStageUsecaseInterface
{
    public function __invoke(ForceFilterInputDTO $input): GetInvestmentsByStageOutputDTO;
}
