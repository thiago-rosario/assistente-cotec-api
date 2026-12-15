<?php

declare(strict_types=1);

use Google\Service\Exception as GoogleServiceException;
use Revolution\Google\Sheets\Facades\Sheets;

const BUILDS_IN_PROGRESS_URI = '/api/web/build-panel/total-builds-in-progress';

beforeEach(function (): void {
    config([
        'google_sheets.cotec_spreadsheet.spreadsheet_id' => 'works-panel-test-spreadsheet',
        'google_sheets.cotec_spreadsheet.sheets' => [
            1 => ['key' => 'caderno-tecnico', 'name' => 'CADERNO TÉCNICO'],
            2 => ['key' => 'fiplan', 'name' => 'FIPLAN'],
        ],
    ]);

    Sheets::shouldReceive('spreadsheet')->with('works-panel-test-spreadsheet')->once()->andReturnSelf();
    Sheets::shouldReceive('sheet')->with("'CADERNO TÉCNICO'")->once()->andReturnSelf();
    Sheets::shouldReceive('range')->with('U2:V')->once()->andReturnSelf();
});

it('returns the integer total using only the status of works without FIPLAN instruments', function (): void {
    Sheets::shouldReceive('get')->once()->andReturn(collect([
        ['STATUS DE OBRA', 'DATA DE INAUGURAÇÃO'],
        ['EM EXECUÇÃO', '15/01/2026'],
        ['EM EXECUÇÃO'],
        ['INAUGURADA', '15/01/2026'],
    ]));

    $response = $this->getJson(BUILDS_IN_PROGRESS_URI);

    $response->assertOk()->assertExactJson([
        'status' => 'success',
        'data' => ['total_builds_in_progress' => 2],
    ])->assertJsonPath('data.total_builds_in_progress', 2);
});

it('returns zero for a valid technical notebook without records', function (): void {
    Sheets::shouldReceive('get')->once()->andReturn(collect([['STATUS DE OBRA']]));

    $response = $this->getJson(BUILDS_IN_PROGRESS_URI);

    $response->assertOk()->assertExactJson([
        'status' => 'success',
        'data' => ['total_builds_in_progress' => 0],
    ]);
});

it('reports a source structure error when the status header is missing', function (): void {
    Sheets::shouldReceive('get')->once()->andReturn(collect([
        [null, 'DATA DE INAUGURAÇÃO'],
    ]));

    $response = $this->getJson(BUILDS_IN_PROGRESS_URI);

    $response->assertInternalServerError()->assertExactJson([
        'status' => 'error',
        'data' => null,
        'message' => 'A coluna STATUS DE OBRA é obrigatória no Caderno Técnico.',
        'code' => 2003,
    ]);
});

it('reports an unavailable source when the provider cannot find the technical notebook', function (): void {
    Sheets::shouldReceive('get')->once()->andThrow(new GoogleServiceException('Provider failure', 404));

    $response = $this->getJson(BUILDS_IN_PROGRESS_URI);

    $response->assertServiceUnavailable()->assertExactJson([
        'status' => 'error',
        'data' => null,
        'message' => 'A fonte do Caderno Técnico está indisponível.',
        'code' => 2002,
    ]);
});

it('reports a read failure using the existing integration error contract', function (): void {
    Sheets::shouldReceive('get')->once()->andThrow(new RuntimeException('Provider read failure'));

    $response = $this->getJson(BUILDS_IN_PROGRESS_URI);

    $response->assertInternalServerError()->assertExactJson([
        'status' => 'error',
        'data' => null,
        'message' => 'Falha ao ler os dados da planilha Google.',
        'code' => 1002,
    ]);
});
