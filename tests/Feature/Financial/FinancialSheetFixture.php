<?php

declare(strict_types=1);

namespace Tests\Feature\Financial;

use Mockery;
use Revolution\Google\Sheets\Facades\Sheets;
use Revolution\Google\Sheets\SheetsClient;
use Throwable;

final class FinancialSheetFixture
{
    public static function configure(): void
    {
        config([
            'google_sheets.cotec_spreadsheet.spreadsheet_id' => 'notebook-test-spreadsheet',
            'google_sheets.cotec_spreadsheet.sheets' => [
                1 => ['key' => 'caderno-tecnico', 'name' => 'CADERNO TÉCNICO'],
            ],
            'google_sheets.finance_spreadsheet.spreadsheet_id' => 'fiplan-test-spreadsheet',
            'google_sheets.finance_spreadsheet.sheets' => [
                2 => ['key' => 'fiplan', 'name' => 'FIPLAN'],
            ],
        ]);
    }

    public static function expectRead(string $spreadsheetId, string $sheet, string $range, array|Throwable $result): void
    {
        $spreadsheet = Mockery::mock(SheetsClient::class);
        Sheets::shouldReceive('spreadsheet')->with($spreadsheetId)->once()->andReturn($spreadsheet);
        $spreadsheet->shouldReceive('sheet')->with($sheet)->once()->andReturnSelf();
        $spreadsheet->shouldReceive('range')->with($range)->once()->andReturnSelf();

        if ($result instanceof Throwable) {
            $spreadsheet->shouldReceive('get')->once()->andThrow($result);
        } else {
            $spreadsheet->shouldReceive('get')->once()->andReturn(collect($result));
        }
    }
}
