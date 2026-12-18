<?php

declare(strict_types=1);

namespace App\BuildPanel\Domain\Repository;

use App\BuildPanel\Domain\Entity\TechnicalNotebookEntity;

interface ClaimsRepositoryInterface
{
    /** @return list<array{sheetRow:int,record:TechnicalNotebookEntity,estimatedAmount:mixed}> */
    public function notebookRecords(): array;
}
