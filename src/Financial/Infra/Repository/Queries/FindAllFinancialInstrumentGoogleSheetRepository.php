<?php

declare(strict_types=1);

namespace App\Financial\Infra\Repository\Queries;

use App\Core\Domain\Entity\GoogleSheetEntity;
use App\Core\Domain\Repository\GoogleSheetRepositoryInterface;
use App\Core\Exception\GoogleSheetReadException;
use Illuminate\Support\Str;

final readonly class FindAllFinancialInstrumentGoogleSheetRepository
{
    private const string FiplanRange = 'C1:L';

    private const int InstrumentColumn = 0;

    private const int PaidAmountColumn = 9;

    public function __construct(
        private GoogleSheetRepositoryInterface $repository,
    ) {}

    /**
     * @return list<array{instrument: string|null, paidAmount: mixed}>
     */
    public function findAll(): array
    {
        $sheet = $this->sheet();
        $rows = $this->repository->readRange($sheet, self::FiplanRange);
        $header = array_shift($rows) ?? [];

        if (
            $this->normalizeHeader($header[self::InstrumentColumn] ?? null) !== 'NUMERO DO INSTRUMENTO'
            || $this->normalizeHeader($header[self::PaidAmountColumn] ?? null) !== 'VALORES ACUMULADOS PAGO'
        ) {
            throw new GoogleSheetReadException(
                message: 'As colunas NÚMERO DO INSTRUMENTO e VALORES ACUMULADOS PAGO são obrigatórias no FIPLAN.',
                spreadsheetId: $sheet->spreadsheetId,
                sheet: $sheet->toDiagnosticArray(),
            );
        }

        return array_map(static function (array $row): array {
            $instrument = $row[self::InstrumentColumn] ?? null;

            return [
                'instrument' => is_string($instrument) || is_int($instrument) ? (string) $instrument : null,
                'paidAmount' => $row[self::PaidAmountColumn] ?? null,
            ];
        }, $rows);
    }

    private function sheet(): GoogleSheetEntity
    {
        $spreadsheetId = config('google_sheets.finance_spreadsheet.spreadsheet_id');
        $sheets = config('google_sheets.finance_spreadsheet.sheets', []);
        $gid = null;
        $name = null;

        foreach (is_array($sheets) ? $sheets : [] as $configuredGid => $sheet) {
            if (is_array($sheet) && ($sheet['key'] ?? null) === 'fiplan') {
                $gid = $configuredGid;
                $name = $sheet['name'] ?? null;

                break;
            }
        }

        if (! is_string($spreadsheetId) || trim($spreadsheetId) === '' || ! is_int($gid) || $gid <= 0 || ! is_string($name) || trim($name) === '') {
            throw new GoogleSheetReadException(message: 'A fonte FIPLAN está sem configuração de planilha ou aba.');
        }

        return new GoogleSheetEntity(trim($spreadsheetId), $gid, trim($name));
    }

    private function normalizeHeader(mixed $header): string
    {
        return is_string($header) ? Str::of($header)->squish()->ascii()->upper()->toString() : '';
    }
}
