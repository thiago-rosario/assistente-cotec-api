<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Interfaces\Usecase;

use App\BuildPanel\Application\DTO\GetTotalBuildsReadyForInaugurationOutputDTO;

interface GetTotalBuildsReadyForInaugurationUsecaseInterface
{
    public function __invoke(): GetTotalBuildsReadyForInaugurationOutputDTO;
}
