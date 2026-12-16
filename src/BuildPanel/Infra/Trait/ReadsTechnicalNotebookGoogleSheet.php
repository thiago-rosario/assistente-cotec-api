<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Trait;

use Google\Service\Exception as GoogleServiceException;
use GuzzleHttp\Exception\ConnectException;
use Illuminate\Support\Collection;
use Revolution\Google\Sheets\Facades\Sheets;
use Throwable;

trait ReadsTechnicalNotebookGoogleSheet
{
    private const string TechnicalNotebookSheetKey = 'caderno-tecnico';

    /**
     * @return Collection<int, mixed>
     */
    private function readRows(string $spreadsheetId, string $sheetName, string $range): Collection
    {
        return retry(
            [250, 500],
            static fn (): Collection => Sheets::spreadsheet($spreadsheetId)
                ->sheet($sheetName)
                ->range($range)
                ->get(),
            when: fn (Throwable $exception): bool => $this->isTransientGoogleFailure($exception),
        );
    }

    private function isTransientGoogleFailure(Throwable $exception): bool
    {
        if ($exception instanceof ConnectException) {
            return true;
        }

        return $exception instanceof GoogleServiceException
            && in_array($exception->getCode(), [429, 500, 502, 503, 504], true);
    }

    private function spreadsheetId(): string
    {
        return (string) config('google_sheets.cotec_spreadsheet.spreadsheet_id');
    }

    private function sheetName(): string
    {
        foreach (config('google_sheets.cotec_spreadsheet.sheets', []) as $sheet) {
            if (is_array($sheet) && ($sheet['key'] ?? null) === self::TechnicalNotebookSheetKey) {
                return (string) ($sheet['name'] ?? '');
            }
        }

        return '';
    }
}
