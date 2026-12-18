<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Repository\Queries;

use App\BuildPanel\Application\Exception\TechnicalNotebookUnavailableException;
use App\BuildPanel\Application\Interfaces\Mapper\TechnicalNotebookSheetMapperInterface;
use App\BuildPanel\Domain\Entity\TechnicalNotebookEntity;
use App\BuildPanel\Infra\Trait\CastsSpreadsheetValues;
use App\BuildPanel\Infra\Trait\NormalizesGoogleSheetText;
use App\Core\Domain\Entity\GoogleSheetEntity;
use App\Core\Domain\Repository\GoogleSheetRepositoryInterface;
use App\Core\Exception\GoogleSheetReadException;
use Google\Service\Exception as GoogleServiceException;
use GuzzleHttp\Exception\ConnectException;

final class FindWorksGoogleSheetRepository
{
    use CastsSpreadsheetValues;
    use NormalizesGoogleSheetText;

    public function __construct(
        private readonly GoogleSheetRepositoryInterface $repository,
        private readonly TechnicalNotebookSheetMapperInterface $mapper,
    ) {}

    /** @return list<TechnicalNotebookEntity> */
    public function notebookRecords(): array
    {
        $columns = [
            0 => 'ITEM', 1 => 'ETAPA', 2 => 'MUNICIPIO', 4 => 'FORÇA',
            16 => 'ETAPA PLEITO', 17 => 'SEI LICITAÇÃO', 18 => 'CONTRATO',
            19 => 'INSTRUMENTO FIPLAN', 20 => 'STATUS DE OBRA',
        ];

        return array_map(fn (array $row): TechnicalNotebookEntity => $this->mapper->fromRow($row), $this->notebookRows($columns));
    }

    /**
     * @param  array<int,string>  $columns
     * @return list<array<string,mixed>>
     */
    private function notebookRows(array $columns): array
    {
        try {
            return $this->rows('caderno-tecnico', 'A2:U', $columns);
        } catch (GoogleSheetReadException $exception) {
            $cause = $exception->getPrevious();
            if ($cause instanceof ConnectException || ($cause instanceof GoogleServiceException && in_array($cause->getCode(), [404, 503, 504], true))) {
                throw new TechnicalNotebookUnavailableException(previous: $exception);
            }
            throw $exception;
        }

    }

    /** @return list<array{municipality:?string,territory:?string}> */
    public function territories(): array
    {
        $rows = $this->rows('pesquisa', 'A2:C', [0 => 'Município', 2 => 'Território de Identidade']);

        return array_map(fn (array $row): array => [
            'municipality' => $this->toString($row['Município']),
            'territory' => $this->toString($row['Território de Identidade']),
        ], $rows);
    }

    /**
     * @param  array<int,string>  $columns
     * @return list<array<string,mixed>>
     */
    private function rows(string $key, string $range, array $columns): array
    {
        $sheet = $this->sheet($key);
        $rows = $this->repository->readRange($sheet, $range);
        $header = array_shift($rows) ?? [];
        foreach ($columns as $index => $label) {
            if (! is_string($header[$index] ?? null) || $this->normalize($header[$index]) !== $this->normalize($label)) {
                throw new GoogleSheetReadException(
                    message: "A coluna {$label} é obrigatória na aba {$sheet->name}.",
                    spreadsheetId: $sheet->spreadsheetId,
                    sheet: $sheet->toDiagnosticArray(),
                );
            }
        }

        return array_map(static function (array $row) use ($columns): array {
            $record = [];
            foreach ($columns as $index => $label) {
                $record[$label] = $row[$index] ?? null;
            }

            return $record;
        }, $rows);
    }

    private function sheet(string $key): GoogleSheetEntity
    {
        $id = config('google_sheets.cotec_spreadsheet.spreadsheet_id');
        $sheets = config('google_sheets.cotec_spreadsheet.sheets', []);
        foreach (is_array($sheets) ? $sheets : [] as $gid => $sheet) {
            if (($sheet['key'] ?? null) === $key && is_int($gid) && $gid > 0 && is_string($id) && trim($id) !== ''
                && is_string($sheet['name'] ?? null) && trim($sheet['name']) !== '') {
                return new GoogleSheetEntity(trim($id), $gid, trim($sheet['name']));
            }
        }

        if ($key === 'caderno-tecnico') {
            throw new TechnicalNotebookUnavailableException;
        }
        throw new GoogleSheetReadException(message: 'A aba PESQUISA está sem configuração.');
    }

    /** @return list<array{item:?string,force:?string,claimStage:?string,status:?string}> */
    public function buildStatusRecords(): array
    {
        $rows = $this->notebookRows([0 => 'ITEM', 4 => 'FORÇA', 16 => 'ETAPA PLEITO', 20 => 'STATUS DE OBRA']);

        return array_map(fn (array $row): array => ['item' => $this->toString($row['ITEM']), 'force' => $this->toString($row['FORÇA']), 'claimStage' => $this->toString($row['ETAPA PLEITO']), 'status' => $this->toString($row['STATUS DE OBRA'])], $rows);
    }
}
