<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Interfaces\Usecase;

use App\BuildPanel\Application\DTO\GetClaimsInputDTO;
use App\BuildPanel\Application\DTO\GetClaimsOutputDTO;

interface GetClaimsUsecaseInterface
{
    public function __invoke(GetClaimsInputDTO $input): GetClaimsOutputDTO;
}
