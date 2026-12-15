<?php

declare(strict_types=1);

use Google\Service\Exception as GoogleServiceException;
use Revolution\Google\Sheets\Facades\Sheets;

const BUILDS_READY_FOR_INAUGURATION_URI = '/api/web/build-panel/total-builds-ready-for-inauguration';

beforeEach(function (): void {
    config([
        'google_sheets.cotec_spreadsheet.spreadsheet_id' => 'works-panel-test-spreadsheet',
        'google_sheets.cotec_spreadsheet.sheets' => [
            2106669123 => ['key' => 'caderno-tecnico', 'name' => 'CADERNO TÉCNICO'],
        ],
    ]);
});

it('returns an integer total for a completed work with a blank date', function (array $row): void {
    mockTechnicalNotebookBuildInaugurationRange();
    Sheets::shouldReceive('get')->once()->andReturn(collect([
        ['STATUS DE OBRA', 'DATA DE INAUGURAÇÃO'],
        $row,
    ]));

    $response = $this->getJson(BUILDS_READY_FOR_INAUGURATION_URI);

    $response->assertOk()->assertExactJson([
        'status' => 'success',
        'data' => ['total' => 1],
    ])->assertJsonPath('data.total', 1);
})->with([
    'null date' => [['CONCLUÍDA', null]],
    'empty date' => [['CONCLUÍDA', '']],
    'whitespace-only date and mixed-case status' => [["\u{00A0} cOnClUíDa \t", " \t\u{00A0} "]],
    'omitted trailing date cell' => [['CONCLUÍDA']],
]);

it('counts distinct rows with the same item and skips structural rows', function (): void {
    $notebook = [
        ['ITEM', 'CADERNO TÉCNICO'],
        ['ITEM', ' STATUS   DE OBRA ', ' data de inauguração '],
        [7, 'CONCLUÍDA', null],
        ['ITEM', 'STATUS DE OBRA', 'DATA DE INAUGURAÇÃO'],
        [],
        [7, 'CONCLUÍDA', null],
    ];
    mockTechnicalNotebookBuildInaugurationRange();
    Sheets::shouldReceive('get')->once()->andReturn(collect($notebook)
        ->map(static fn (array $row): array => array_slice($row, 1, 2)));

    $response = $this->getJson(BUILDS_READY_FOR_INAUGURATION_URI);

    $response->assertOk()->assertExactJson([
        'status' => 'success',
        'data' => ['total' => 2],
    ]);
});

it('returns the reference total of ten eligible works', function (): void {
    mockTechnicalNotebookBuildInaugurationRange();
    Sheets::shouldReceive('get')->once()->andReturn(collect([
        ['STATUS DE OBRA', 'DATA DE INAUGURAÇÃO'],
        ...array_fill(0, 10, ['CONCLUÍDA', '']),
        ['CONCLUÍDA', '15/12/2026'],
        ['EM EXECUÇÃO', null],
    ]));

    $this->getJson(BUILDS_READY_FOR_INAUGURATION_URI)->assertOk()->assertExactJson([
        'status' => 'success',
        'data' => ['total' => 10],
    ]);
});

it('returns zero for a valid sheet without eligible works', function (): void {
    mockTechnicalNotebookBuildInaugurationRange();
    Sheets::shouldReceive('get')->once()->andReturn(collect([
        ['STATUS DE OBRA', 'DATA DE INAUGURAÇÃO'],
        ['  concluída  ', ' 15/12/2026 '],
        ['CONCLUÍDA', 46371],
        ['CONCLUÍDA', ' Não  se aplica '],
        ['CONCLUÍDA', '31/02/2026'],
        ['CONCLUÍDA', 'a definir'],
        ['CONCLUÍDA', false],
        ['CONCLUÍDA', 0],
        [' ENTREGUE ', null],
        ['INAUGURADA', ''],
        [' em   execução ', ' '],
        ['PARALISADA'],
        ['CONCLUIDA'],
        ['', null],
    ]));

    $response = $this->getJson(BUILDS_READY_FOR_INAUGURATION_URI);

    $response->assertOk()->assertExactJson([
        'status' => 'success',
        'data' => ['total' => 0],
    ]);
});

it('reports a source structure error when either mandatory column is missing', function (array $rows): void {
    mockTechnicalNotebookBuildInaugurationRange();
    Sheets::shouldReceive('get')->once()->andReturn(collect($rows));

    $response = $this->getJson(BUILDS_READY_FOR_INAUGURATION_URI);

    $response->assertInternalServerError()->assertExactJson([
        'status' => 'error',
        'data' => null,
        'message' => 'As colunas STATUS DE OBRA e DATA DE INAUGURAÇÃO são obrigatórias no Caderno Técnico.',
        'code' => 2003,
    ]);
})->with([
    'missing build status' => [[[null, 'DATA DE INAUGURAÇÃO']]],
    'missing inauguration date' => [[['STATUS DE OBRA']]],
    'no headers' => [[]],
]);

it('reports an unavailable source when the provider cannot find the technical notebook', function (): void {
    mockTechnicalNotebookBuildInaugurationRange();
    Sheets::shouldReceive('get')->once()->andThrow(new GoogleServiceException('Provider failure', 404));

    $response = $this->getJson(BUILDS_READY_FOR_INAUGURATION_URI);

    $response->assertServiceUnavailable()->assertExactJson([
        'status' => 'error',
        'data' => null,
        'message' => 'A fonte do Caderno Técnico está indisponível.',
        'code' => 2002,
    ]);
});

it('reports a read failure instead of returning a total', function (): void {
    mockTechnicalNotebookBuildInaugurationRange();
    Sheets::shouldReceive('get')->once()->andThrow(new RuntimeException('Provider read failure'));

    $response = $this->getJson(BUILDS_READY_FOR_INAUGURATION_URI);

    $response->assertInternalServerError()->assertExactJson([
        'status' => 'error',
        'data' => null,
        'message' => 'Falha ao ler os dados da planilha Google.',
        'code' => 1002,
    ]);
});

function mockTechnicalNotebookBuildInaugurationRange(): void
{
    Sheets::shouldReceive('spreadsheet')->with('works-panel-test-spreadsheet')->once()->andReturnSelf();
    Sheets::shouldReceive('sheet')->with("'CADERNO TÉCNICO'")->once()->andReturnSelf();
    Sheets::shouldReceive('range')->with('U2:V')->once()->andReturnSelf();
}
