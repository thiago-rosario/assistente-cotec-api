<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Usecase;

use App\BuildPanel\Application\DTO\GetTotalBuildsInProgressOutputDTO;
use App\BuildPanel\Application\Interfaces\Mapper\TechnicalNotebookSheetMapperInterface;
use App\BuildPanel\Application\Interfaces\Usecase\GetTotalBuildsInProgressUsecaseInterface;
use App\BuildPanel\Domain\Repository\TechnicalNotebookRepositoryInterface;

class GetTotalBuildsInProgressUsecase implements GetTotalBuildsInProgressUsecaseInterface
{
    public function __construct(
        private readonly TechnicalNotebookRepositoryInterface $repository,
        private readonly TechnicalNotebookSheetMapperInterface $mapper,
    ) {}

    public function __invoke(): GetTotalBuildsInProgressOutputDTO
    {
        $records = $this->mapper->fromBuildInaugurationRows(
            $this->repository->buildInaugurationRecords(),
            includeInaugurationDate: false,
        );
        $totalBuildsInProgress = 0;

        foreach ($records as $record) {
            if ($record->buildStatus === 'EM EXECUÇÃO') {
                $totalBuildsInProgress++;
            }
        }

        return new GetTotalBuildsInProgressOutputDTO(totalBuildsInProgress: $totalBuildsInProgress);
    }
}
