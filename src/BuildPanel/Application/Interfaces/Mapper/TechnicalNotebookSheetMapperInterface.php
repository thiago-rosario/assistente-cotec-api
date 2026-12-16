<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Interfaces\Mapper;

use App\BuildPanel\Domain\Entity\TechnicalNotebookEntity;
use App\BuildPanel\Domain\ValueObject\TechnicalNotebookInaugurationValueObject;

interface TechnicalNotebookSheetMapperInterface
{
    public function fromRow(array $row): TechnicalNotebookEntity;

    public function fromClaimStageCell(mixed $cell): ?string;

    /**
     * @param  array<int, mixed>  $rows
     * @return list<TechnicalNotebookInaugurationValueObject>
     */
    public function fromBuildInaugurationRows(array $rows, bool $includeInaugurationDate = true): array;

    public function fromBuildInaugurationCells(mixed $buildStatus, mixed $inaugurationDate): TechnicalNotebookInaugurationValueObject;
}
