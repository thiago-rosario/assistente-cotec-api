<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Interfaces\Usecase;

use App\BuildPanel\Application\DTO\GetForceDistributionOutputDTO;

interface GetForceDistributionUsecaseInterface
{
    public function __invoke(): GetForceDistributionOutputDTO;
}
