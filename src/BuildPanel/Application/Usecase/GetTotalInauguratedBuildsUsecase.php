<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Usecase;

use App\BuildPanel\Application\DTO\GetTotalInauguratedBuildsOutputDTO;
use App\BuildPanel\Application\Interfaces\Mapper\TechnicalNotebookSheetMapperInterface;
use App\BuildPanel\Application\Interfaces\Usecase\GetTotalInauguratedBuildsUsecaseInterface;
use App\BuildPanel\Domain\Repository\TechnicalNotebookRepositoryInterface;

class GetTotalInauguratedBuildsUsecase implements GetTotalInauguratedBuildsUsecaseInterface
{
    public function __construct(
        private readonly TechnicalNotebookRepositoryInterface $repository,
        private readonly TechnicalNotebookSheetMapperInterface $mapper,
    ) {}

    public function __invoke(): GetTotalInauguratedBuildsOutputDTO
    {
        $records = $this->mapper->fromBuildInaugurationRows(
            $this->repository->buildInaugurationRecords(),
            includeInaugurationDate: false,
        );
        $totalInauguratedBuilds = 0;

        foreach ($records as $record) {
            if ($record->buildStatus === 'INAUGURADA') {
                $totalInauguratedBuilds++;
            }
        }

        return new GetTotalInauguratedBuildsOutputDTO(totalInauguratedBuilds: $totalInauguratedBuilds);
    }
}
