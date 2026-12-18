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
        return $this->readAmounts(self::FiplanRange, [self::PaidAmountColumn => ['VALORES ACUMULADOS PAGO', 'paidAmount']]);
    }

    /** @return list<array{instrument: string|null, initialAmount: mixed}> */
    public function initialAmounts(): array
    {
        return $this->readAmounts('C1:H', [5 => ['VALOR INICIAL', 'initialAmount']]);
    }

    /** @return list<array{instrument: string|null, initialAmount: mixed, currentAmount: mixed}> */
    public function initialAndCurrentAmounts(): array
    {
        return $this->readAmounts('C1:I', [
            5 => ['VALOR INICIAL', 'initialAmount'],
            6 => ['VALOR ATUAL', 'currentAmount'],
        ]);
    }

    /**
     * @param  array<int, array{string, string}>  $columns
     * @return list<array<string,mixed>>
     */
    private function readAmounts(string $range, array $columns): array
    {
        $sheet = $this->sheet();
        $rows = $this->repository->readRange($sheet, $range);
        $header = array_shift($rows) ?? [];

        foreach ($columns as $column => [$label]) {
            if ($this->normalizeHeader($header[self::InstrumentColumn] ?? null) !== 'NUMERO DO INSTRUMENTO'
                || $this->normalizeHeader($header[$column] ?? null) !== $label) {
                throw new GoogleSheetReadException(
                    message: "As colunas NÚMERO DO INSTRUMENTO e {$label} são obrigatórias no FIPLAN.",
                    spreadsheetId: $sheet->spreadsheetId,
                    sheet: $sheet->toDiagnosticArray(),
                );
            }
        }

        return array_map(static function (array $row) use ($columns): array {
            $instrument = $row[self::InstrumentColumn] ?? null;
            $record = ['instrument' => is_string($instrument) || is_int($instrument) ? (string) $instrument : null];
            foreach ($columns as $column => [, $key]) {
                $record[$key] = $row[$column] ?? null;
            }

            return $record;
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

    /** @return list<array{instrument: string|null, currentAmount: mixed}> */
    public function currentAmounts(): array
    {
        return $this->readAmounts('C1:I', [6 => ['VALOR ATUAL', 'currentAmount']]);
    }

    /** @return list<array{instrument: string|null, currentAmount: mixed, paidAmount: mixed}> */
    public function currentAndPaidAmounts(): array
    {
        return $this->readAmounts(self::FiplanRange, [
            6 => ['VALOR ATUAL', 'currentAmount'],
            self::PaidAmountColumn => ['VALORES ACUMULADOS PAGO', 'paidAmount'],
        ]);
    }

    /** @return list<array{instrument:?string, initialAmount:mixed,currentAmount:mixed,paidAmount:mixed}> */
    public function investmentAmounts(): array
    {
        return $this->readAmounts(self::FiplanRange, [
            5 => ['VALOR INICIAL', 'initialAmount'], 6 => ['VALOR ATUAL', 'currentAmount'], self::PaidAmountColumn => ['VALORES ACUMULADOS PAGO', 'paidAmount'],
        ]);
    }
}
