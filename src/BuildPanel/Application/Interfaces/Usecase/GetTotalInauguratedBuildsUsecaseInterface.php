<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Interfaces\Usecase;

use App\BuildPanel\Application\DTO\GetTotalInauguratedBuildsOutputDTO;

interface GetTotalInauguratedBuildsUsecaseInterface
{
    public function __invoke(): GetTotalInauguratedBuildsOutputDTO;
}
