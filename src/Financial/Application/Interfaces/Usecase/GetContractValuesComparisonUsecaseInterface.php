<?php

declare(strict_types=1);

namespace App\Financial\Application\Interfaces\Usecase;

use App\Financial\Application\DTO\GetContractValuesComparisonOutputDTO;

interface GetContractValuesComparisonUsecaseInterface
{
    public function __invoke(): GetContractValuesComparisonOutputDTO;
}
