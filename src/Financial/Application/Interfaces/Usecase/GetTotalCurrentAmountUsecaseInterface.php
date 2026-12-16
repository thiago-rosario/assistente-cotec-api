<?php

declare(strict_types=1);

namespace App\Financial\Application\Interfaces\Usecase;

use App\Financial\Application\DTO\ForceFilterInputDTO;
use App\Financial\Application\DTO\GetTotalCurrentAmountOutputDTO;

interface GetTotalCurrentAmountUsecaseInterface
{
    public function __invoke(ForceFilterInputDTO $input): GetTotalCurrentAmountOutputDTO;
}
