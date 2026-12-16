<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Interfaces\Usecase;

use App\BuildPanel\Application\DTO\GetTotalClaimsOutputDTO;

interface GetTotalClaimsUsecaseInterface
{
    public function __invoke(): GetTotalClaimsOutputDTO;
}
