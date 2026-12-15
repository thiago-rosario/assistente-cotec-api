<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Repository\Queries;

use App\BuildPanel\Application\Exception\TechnicalNotebookUnavailableException;
use App\BuildPanel\Infra\Trait\ReadsTechnicalNotebookGoogleSheet;
use App\Core\Exception\GoogleSheetReadException;
use Google\Service\Exception as GoogleServiceException;
use GuzzleHttp\Exception\ConnectException;
use Throwable;

class FindTechnicalNotebookBuildInaugurationRecordsGoogleSheetRepository
{
    use ReadsTechnicalNotebookGoogleSheet;

    private const string BuildInaugurationRange = 'U2:V';

    /**
     * @return array<int, mixed> Raw rows in source order.
     */
    public function buildInaugurationRecords(): array
    {
        $spreadsheetId = trim($this->spreadsheetId());
        $sheetName = $this->sheetName();

        if ($spreadsheetId === '' || trim($sheetName) === '') {
            throw new TechnicalNotebookUnavailableException;
        }

        $quotedSheetName = "'".str_replace("'", "''", $sheetName)."'";

        try {
            return $this->readRows($spreadsheetId, $quotedSheetName, self::BuildInaugurationRange)->all();
        } catch (Throwable $exception) {
            if (
                $exception instanceof ConnectException
                || ($exception instanceof GoogleServiceException && in_array($exception->getCode(), [404, 503, 504], true))
            ) {
                throw new TechnicalNotebookUnavailableException(previous: $exception);
            }

            throw new GoogleSheetReadException(previous: $exception, spreadsheetId: $spreadsheetId);
        }
    }
}
