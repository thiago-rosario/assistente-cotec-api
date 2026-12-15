<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Repository\Queries;

use App\BuildPanel\Application\Interfaces\Mapper\TechnicalNotebookSheetMapperInterface;
use App\BuildPanel\Domain\Entity\TechnicalNotebookEntity;
use App\BuildPanel\Infra\Trait\NormalizesGoogleSheetText;
use App\BuildPanel\Infra\Trait\ReadsTechnicalNotebookGoogleSheet;

class FindAllTechnicalNotebookGoogleSheetRepository
{
    use NormalizesGoogleSheetText;
    use ReadsTechnicalNotebookGoogleSheet;

    private const string ReadRange = 'A:ZZ';

    public function __construct(
        private readonly TechnicalNotebookSheetMapperInterface $mapper,
    ) {}

    /**
     * @return list<TechnicalNotebookEntity>
     */
    public function findAllSheet(): array
    {
        $rows = $this->readRows($this->spreadsheetId(), $this->sheetName(), self::ReadRange);

        if ($rows->isEmpty()) {
            return [];
        }

        $rows = $rows
            ->map(fn (mixed $row): array => $this->toArray($row))
            ->values();

        $headerIndex = $rows->search(fn (array $row): bool => $this->isHeaderRow($row));

        if ($headerIndex === false) {
            return [];
        }

        $header = $rows->get($headerIndex);

        return $rows
            ->slice($headerIndex + 1)
            ->map(fn (array $row): array => $this->combineHeader($header, $row))
            ->filter(fn (array $row): bool => $this->hasUsefulData($row))
            ->map(fn (array $row): TechnicalNotebookEntity => $this->mapper->fromRow($row))
            ->values()
            ->all();
    }

    /**
     * @return array<int, mixed>
     */
    private function toArray(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (is_object($value) && method_exists($value, 'toArray')) {
            return $value->toArray();
        }

        return [];
    }

    /**
     * @param  array<int, mixed>  $row
     */
    private function isHeaderRow(array $row): bool
    {
        $columns = array_map(fn (mixed $value): string => $this->normalize((string) $value), $row);

        return in_array('municipio', $columns, true)
            && (
                in_array('processo', $columns, true)
                || in_array('pleito', $columns, true)
                || in_array('status de obra', $columns, true)
            );
    }

    /**
     * @param  array<int, mixed>  $header
     * @param  array<int, mixed>  $row
     * @return array<array-key, mixed>
     */
    private function combineHeader(array $header, array $row): array
    {
        $header = array_map(fn (mixed $value): string => trim((string) $value), $header);
        $row = array_pad($row, count($header), null);

        return array_combine($header, array_slice($row, 0, count($header)));
    }

    /**
     * @param  array<array-key, mixed>  $row
     */
    private function hasUsefulData(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string) $value) !== '') {
                return true;
            }
        }

        return false;
    }
}
