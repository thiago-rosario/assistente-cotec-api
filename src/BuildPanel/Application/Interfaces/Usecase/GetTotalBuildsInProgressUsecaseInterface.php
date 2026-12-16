<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Interfaces\Usecase;

use App\BuildPanel\Application\DTO\GetTotalBuildsInProgressOutputDTO;

interface GetTotalBuildsInProgressUsecaseInterface
{
    public function __invoke(): GetTotalBuildsInProgressOutputDTO;
}
