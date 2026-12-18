<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Interfaces\Usecase;

use App\BuildPanel\Application\DTO\GetWorksInputDTO;
use App\BuildPanel\Application\DTO\GetWorksOutputDTO;

interface GetWorksUsecaseInterface
{
    public function __invoke(GetWorksInputDTO $input): GetWorksOutputDTO;
}
