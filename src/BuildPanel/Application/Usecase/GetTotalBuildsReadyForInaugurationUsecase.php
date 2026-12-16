<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Usecase;

use App\BuildPanel\Application\DTO\GetTotalBuildsReadyForInaugurationOutputDTO;
use App\BuildPanel\Application\Interfaces\Mapper\TechnicalNotebookSheetMapperInterface;
use App\BuildPanel\Application\Interfaces\Usecase\GetTotalBuildsReadyForInaugurationUsecaseInterface;
use App\BuildPanel\Domain\Repository\TechnicalNotebookRepositoryInterface;

class GetTotalBuildsReadyForInaugurationUsecase implements GetTotalBuildsReadyForInaugurationUsecaseInterface
{
    public function __construct(
        private readonly TechnicalNotebookRepositoryInterface $repository,
        private readonly TechnicalNotebookSheetMapperInterface $mapper,
    ) {}

    public function __invoke(): GetTotalBuildsReadyForInaugurationOutputDTO
    {
        $records = $this->mapper->fromBuildInaugurationRows($this->repository->buildInaugurationRecords());
        $totalBuildsReadyForInauguration = 0;

        foreach ($records as $record) {
            if ($record->isReadyForInauguration()) {
                $totalBuildsReadyForInauguration++;
            }
        }

        return new GetTotalBuildsReadyForInaugurationOutputDTO($totalBuildsReadyForInauguration);
    }
}
