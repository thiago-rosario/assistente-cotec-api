<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Repository\Queries;

use App\BuildPanel\Application\Exception\TechnicalNotebookUnavailableException;
use App\BuildPanel\Application\Interfaces\Mapper\TechnicalNotebookSheetMapperInterface;
use App\BuildPanel\Domain\Entity\TechnicalNotebookEntity;
use App\BuildPanel\Infra\Trait\NormalizesGoogleSheetText;
use App\Core\Domain\Entity\GoogleSheetEntity;
use App\Core\Domain\Repository\GoogleSheetRepositoryInterface;
use App\Core\Exception\GoogleSheetReadException;
use Google\Service\Exception as GoogleServiceException;
use GuzzleHttp\Exception\ConnectException;

final class FindClaimsGoogleSheetRepository
{
    use NormalizesGoogleSheetText;

    public function __construct(
        private readonly GoogleSheetRepositoryInterface $repository,
        private readonly TechnicalNotebookSheetMapperInterface $mapper,
    ) {}

    /** @return list<array{sheetRow:int,record:TechnicalNotebookEntity,estimatedAmount:mixed}> */
    public function notebookRecords(): array
    {
        $sheet = $this->sheet();
        try {
            $rows = $this->repository->readRange($sheet, 'C2:Q');
        } catch (GoogleSheetReadException $exception) {
            $cause = $exception->getPrevious();
            if ($cause instanceof ConnectException || ($cause instanceof GoogleServiceException && in_array($cause->getCode(), [404, 503, 504], true))) {
                throw new TechnicalNotebookUnavailableException(previous: $exception);
            }
            throw $exception;
        }

        $columns = [
            0 => 'MUNICIPIO', 1 => 'PROCESSO', 2 => 'FORÇA', 4 => 'TIPOLOGIA',
            5 => 'OBS. TIPOLOGIA', 6 => 'VALOR ESTIMADO', 7 => 'VISTORIA',
            8 => 'RELATÓRIO SEI', 9 => 'STATUS DO TERRENO', 10 => 'REGULARIZAÇÃO FUNDIÁRIA',
            12 => 'AMBIENTAL', 14 => 'ETAPA PLEITO',
        ];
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

        $records = [];
        foreach ($rows as $offset => $row) {
            $cells = [];
            foreach ($columns as $index => $label) {
                $cells[$label] = $row[$index] ?? null;
            }
            $estimate = $cells['VALOR ESTIMADO'];
            unset($cells['VALOR ESTIMADO']);
            $records[] = [
                'sheetRow' => $offset + 3,
                'record' => $this->mapper->fromRow($cells),
                'estimatedAmount' => $estimate,
            ];
        }

        return $records;
    }

    private function sheet(): GoogleSheetEntity
    {
        $id = config('google_sheets.cotec_spreadsheet.spreadsheet_id');
        $sheets = config('google_sheets.cotec_spreadsheet.sheets', []);
        foreach (is_array($sheets) ? $sheets : [] as $gid => $sheet) {
            if (($sheet['key'] ?? null) === 'caderno-tecnico' && is_int($gid) && $gid > 0 && is_string($id) && trim($id) !== ''
                && is_string($sheet['name'] ?? null) && trim($sheet['name']) !== '') {
                return new GoogleSheetEntity(trim($id), $gid, trim($sheet['name']));
            }
        }

        throw new TechnicalNotebookUnavailableException;
    }
}
