<?php

declare(strict_types=1);

namespace App\Financial\Application\Interfaces\Usecase;

use App\Financial\Application\DTO\GetTotalInitialAmountInputDTO;
use App\Financial\Application\DTO\GetTotalInitialAmountOutputDTO;

interface GetTotalInitialAmountUsecaseInterface
{
    public function __invoke(GetTotalInitialAmountInputDTO $input): GetTotalInitialAmountOutputDTO;
}
