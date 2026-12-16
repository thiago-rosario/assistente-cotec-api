<?php

declare(strict_types=1);

namespace App\Core\Infra\Repository\SheetRepository;

use App\Core\Application\Interfaces\Mapper\GoogleSheetRowMapperInterface;
use App\Core\Domain\Entity\GoogleSheetEntity;
use App\Core\Exception\GoogleSheetReadException;
use Illuminate\Support\Collection;
use Revolution\Google\Sheets\Facades\Sheets;
use Throwable;

class ReadGoogleSheetRepository
{
    private const string ReadRange = 'A:ZZ';

    public function __construct(
        private readonly GoogleSheetRowMapperInterface $mapper,
    ) {}

    public function readSheet(GoogleSheetEntity $sheet): array
    {
        $rows = $this->getRows($sheet, self::ReadRange);
        $header = $rows->shift() ?? [];
        $values = $this->mapper->mapRowsToHeader($header, $rows);

        return [
            'gid' => $sheet->gid,
            'sheet' => $sheet->name,
            'total' => $values->count(),
            'data' => $values->values(),
        ];
    }

    /**
     * @return list<array<int, mixed>>
     */
    public function readRange(GoogleSheetEntity $sheet, string $range): array
    {
        try {
            return $this->getRows($sheet, $range)->values()->all();
        } catch (Throwable $exception) {
            throw new GoogleSheetReadException(
                previous: $exception,
                spreadsheetId: $sheet->spreadsheetId,
                sheet: $sheet->toDiagnosticArray(),
            );
        }
    }

    /**
     * @return Collection<int, array<int, mixed>>
     */
    private function getRows(GoogleSheetEntity $sheet, string $range): Collection
    {
        return Sheets::spreadsheet($sheet->spreadsheetId)
            ->sheet($sheet->quotedRangeName())
            ->range($range)
            ->get();
    }
}
