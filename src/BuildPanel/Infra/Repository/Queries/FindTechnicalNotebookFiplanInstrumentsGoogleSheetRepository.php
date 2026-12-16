<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Repository\Queries;

use App\BuildPanel\Application\Exception\TechnicalNotebookUnavailableException;
use App\BuildPanel\Infra\Trait\NormalizesGoogleSheetText;
use App\BuildPanel\Infra\Trait\ReadsTechnicalNotebookGoogleSheet;
use App\Core\Exception\GoogleSheetReadException;
use Google\Service\Exception as GoogleServiceException;
use GuzzleHttp\Exception\ConnectException;
use Throwable;

class FindTechnicalNotebookFiplanInstrumentsGoogleSheetRepository
{
    use NormalizesGoogleSheetText;
    use ReadsTechnicalNotebookGoogleSheet;

    private const string FiplanInstrumentRange = 'T2:T';

    private const string FiplanInstrumentHeader = 'instrumento fiplan';

    /**
     * @return list<string|null>
     */
    public function fiplanInstruments(): array
    {
        $spreadsheetId = trim($this->spreadsheetId());
        $sheetName = $this->sheetName();

        if ($spreadsheetId === '' || trim($sheetName) === '') {
            throw new TechnicalNotebookUnavailableException;
        }

        $quotedSheetName = "'".str_replace("'", "''", $sheetName)."'";

        try {
            $rows = $this->readRows($spreadsheetId, $quotedSheetName, self::FiplanInstrumentRange);
        } catch (Throwable $exception) {
            if (
                $exception instanceof ConnectException
                || ($exception instanceof GoogleServiceException && in_array($exception->getCode(), [404, 503, 504], true))
            ) {
                throw new TechnicalNotebookUnavailableException(previous: $exception);
            }

            throw new GoogleSheetReadException(previous: $exception, spreadsheetId: $spreadsheetId);
        }

        $header = $rows->first()[0] ?? null;

        if (! is_string($header) || $this->normalize($header) !== self::FiplanInstrumentHeader) {
            throw new GoogleSheetReadException(
                message: 'A coluna INSTRUMENTO FIPLAN é obrigatória no Caderno Técnico.',
                spreadsheetId: $spreadsheetId,
            );
        }

        return $rows->skip(1)->map(static function (array $row): ?string {
            $instrument = $row[0] ?? null;

            return is_string($instrument) || is_int($instrument) ? (string) $instrument : null;
        })->values()->all();
    }
}
