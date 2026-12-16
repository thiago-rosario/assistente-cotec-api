<?php

declare(strict_types=1);

namespace App\Financial\Application\Interfaces\Usecase;

use App\Financial\Application\DTO\GetTotalAddendumAmountOutputDTO;
use App\Financial\Application\DTO\GetTotalInitialAmountInputDTO;

interface GetTotalAddendumAmountUsecaseInterface
{
    public function __invoke(GetTotalInitialAmountInputDTO $input): GetTotalAddendumAmountOutputDTO;
}
