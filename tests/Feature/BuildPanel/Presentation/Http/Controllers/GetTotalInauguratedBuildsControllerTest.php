<?php

declare(strict_types=1);

use Google\Service\Exception as GoogleServiceException;
use Revolution\Google\Sheets\Facades\Sheets;

const INAUGURATED_BUILDS_URI = '/api/web/build-panel/total-inaugurated-builds';

beforeEach(function (): void {
    config([
        'google_sheets.cotec_spreadsheet.spreadsheet_id' => 'works-panel-test-spreadsheet',
        'google_sheets.cotec_spreadsheet.sheets' => [
            2106669123 => ['key' => 'caderno-tecnico', 'name' => 'CADERNO TÉCNICO'],
        ],
    ]);

    Sheets::shouldReceive('spreadsheet')->with('works-panel-test-spreadsheet')->once()->andReturnSelf();
    Sheets::shouldReceive('sheet')->with("'CADERNO TÉCNICO'")->once()->andReturnSelf();
    Sheets::shouldReceive('range')->with('U2:V')->once()->andReturnSelf();
});

it('returns the integer total in the JSend contract with only the status header', function (): void {
    Sheets::shouldReceive('get')->once()->andReturn(collect([
        ['STATUS DE OBRA'],
        ['INAUGURADA'],
        ["\u{00A0} inaugurada \t", '15/12/2026'],
        ['ENTREGUE', '15/12/2026'],
        [null, '15/12/2026'],
    ]));

    $response = $this->getJson(INAUGURATED_BUILDS_URI);

    $response->assertOk()->assertExactJson([
        'status' => 'success',
        'data' => ['total_inaugurated_builds' => 2],
    ])->assertJsonPath('data.total_inaugurated_builds', 2);
});

it('returns zero for a valid technical notebook without inaugurated works', function (): void {
    Sheets::shouldReceive('get')->once()->andReturn(collect([
        ['STATUS DE OBRA', 'DATA DE INAUGURAÇÃO'],
        ['CONCLUÍDA', '15/12/2026'],
        [''],
    ]));

    $response = $this->getJson(INAUGURATED_BUILDS_URI);

    $response->assertOk()->assertExactJson([
        'status' => 'success',
        'data' => ['total_inaugurated_builds' => 0],
    ]);
});

it('reports a source structure error when the status header is missing', function (): void {
    Sheets::shouldReceive('get')->once()->andReturn(collect([
        [null, 'DATA DE INAUGURAÇÃO'],
    ]));

    $response = $this->getJson(INAUGURATED_BUILDS_URI);

    $response->assertInternalServerError()->assertExactJson([
        'status' => 'error',
        'data' => null,
        'message' => 'A coluna STATUS DE OBRA é obrigatória no Caderno Técnico.',
        'code' => 2003,
    ]);
});

it('reports an unavailable source when the provider cannot find the technical notebook', function (): void {
    Sheets::shouldReceive('get')->once()->andThrow(new GoogleServiceException('Provider failure', 404));

    $response = $this->getJson(INAUGURATED_BUILDS_URI);

    $response->assertServiceUnavailable()->assertExactJson([
        'status' => 'error',
        'data' => null,
        'message' => 'A fonte do Caderno Técnico está indisponível.',
        'code' => 2002,
    ]);
});

it('reports a read failure using the existing integration error contract', function (): void {
    Sheets::shouldReceive('get')->once()->andThrow(new RuntimeException('Provider read failure'));

    $response = $this->getJson(INAUGURATED_BUILDS_URI);

    $response->assertInternalServerError()->assertExactJson([
        'status' => 'error',
        'data' => null,
        'message' => 'Falha ao ler os dados da planilha Google.',
        'code' => 1002,
    ]);
});
