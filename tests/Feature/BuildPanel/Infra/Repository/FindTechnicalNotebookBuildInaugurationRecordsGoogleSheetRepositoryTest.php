<?php

declare(strict_types=1);

use App\BuildPanel\Infra\Repository\Queries\FindTechnicalNotebookBuildInaugurationRecordsGoogleSheetRepository;
use Revolution\Google\Sheets\Facades\Sheets;

it('returns the inauguration range exactly as supplied by Google Sheets', function (array $rows): void {
    config([
        'google_sheets.cotec_spreadsheet.spreadsheet_id' => 'test-spreadsheet',
        'google_sheets.cotec_spreadsheet.sheets' => [
            ['key' => 'caderno-tecnico', 'name' => "CADERNO D'OBRAS"],
        ],
    ]);

    Sheets::shouldReceive('spreadsheet')->with('test-spreadsheet')->once()->andReturnSelf();
    Sheets::shouldReceive('sheet')->with("'CADERNO D''OBRAS'")->once()->andReturnSelf();
    Sheets::shouldReceive('range')->with('U2:V')->once()->andReturnSelf();
    Sheets::shouldReceive('get')->once()->andReturn(collect($rows));

    $repository = app(FindTechnicalNotebookBuildInaugurationRecordsGoogleSheetRepository::class);

    expect($repository->buildInaugurationRecords())->toBe($rows);
})->with([
    'headers, blank rows and repeated records' => [[
        2 => [' CADERNO TÉCNICO '],
        4 => ['STATUS DE OBRA', 'DATA DE INAUGURAÇÃO'],
        5 => [' concluída ', ' '],
        6 => [],
        7 => ['STATUS DE OBRA', 'DATA DE INAUGURAÇÃO'],
        8 => [' concluída ', ' '],
    ]],
    'no valid header' => [[['CONCLUÍDA', null]]],
]);
