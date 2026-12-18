<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Interfaces\Usecase;

use App\BuildPanel\Application\DTO\GetBuildsByStatusOutputDTO;
use App\Financial\Application\DTO\ForceFilterInputDTO;

interface GetBuildsByStatusUsecaseInterface
{
    public function __invoke(ForceFilterInputDTO $input): GetBuildsByStatusOutputDTO;
}
