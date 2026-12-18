<?php

declare(strict_types=1);

namespace App\BuildPanel\Domain\Repository;

use App\BuildPanel\Domain\Entity\TechnicalNotebookEntity;

interface WorksRepositoryInterface
{
    /** @return list<TechnicalNotebookEntity> */
    public function notebookRecords(): array;

    /** @return list<array{municipality:?string,territory:?string}> */
    public function territories(): array;

    /** @return list<array{item:?string,force:?string,claimStage:?string,status:?string}> */
    public function buildStatusRecords(): array;
}
