<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Repository;

use App\BuildPanel\Domain\Repository\WorksRepositoryInterface;
use App\BuildPanel\Infra\Repository\Queries\FindWorksGoogleSheetRepository;

final readonly class WorksGoogleSheetRepository implements WorksRepositoryInterface
{
    public function __construct(
        private FindWorksGoogleSheetRepository $query
    ) {}

    public function notebookRecords(): array
    {
        return $this->query->notebookRecords();
    }

    public function territories(): array
    {
        return $this->query->territories();
    }

    /** @return list<array{item:?string,force:?string,claimStage:?string,status:?string}> */
    public function buildStatusRecords(): array
    {
        return $this->query->buildStatusRecords();
    }
}
