<?php

declare(strict_types=1);

use Google\Service\Exception as GoogleServiceException;
use Illuminate\Support\Sleep;
use Revolution\Google\Sheets\Facades\Sheets;

const TOTAL_CLAIMS_URI = '/api/web/build-panel/overview/claims';

beforeEach(function (): void {
    config([
        'google_sheets.cotec_spreadsheet.spreadsheet_id' => 'works-panel-test-spreadsheet',
        'google_sheets.cotec_spreadsheet.sheets' => [
            2106669123 => ['key' => 'caderno-tecnico', 'name' => 'CADERNO TÉCNICO'],
        ],
    ]);
});

afterEach(function (): void {
    Sleep::fake(false);
});

it('exposes the claims overview without requiring a bearer token', function (): void {
    mockTechnicalNotebookClaimStageRange();
    Sheets::shouldReceive('get')->once()->andReturn(collect([['ETAPA PLEITO'], ['PLEITO']]));

    $response = $this->getJson(TOTAL_CLAIMS_URI);

    $response->assertOk()->assertJsonPath('data.totalClaims', 1);
});

it('returns only the total of qualifying source rows', function (): void {
    mockTechnicalNotebookClaimStageRange();
    Sheets::shouldReceive('get')->once()->andReturn(collect([
        ['ETAPA PLEITO'],
        ['PLEITO'],
        ['PLEITO'],
        ['  pleito-proinfra  '],
        ['LICITADO'],
        ['em licitação'],
        [null],
        [''],
        [],
        ['ETAPA NÃO CADASTRADA'],
        ['PLEITO EM ANÁLISE'],
    ]));

    $response = $this->getJson(TOTAL_CLAIMS_URI);

    $response->assertOk()->assertExactJson([
        'status' => 'success',
        'data' => ['totalClaims' => 3],
    ])->assertJsonPath('data.totalClaims', 3);
});

it('returns zero when the valid source has no operational rows', function (): void {
    mockTechnicalNotebookClaimStageRange();
    Sheets::shouldReceive('get')->once()->andReturn(collect([['ETAPA PLEITO']]));

    $response = $this->getJson(TOTAL_CLAIMS_URI);

    $response->assertOk()->assertExactJson([
        'status' => 'success',
        'data' => ['totalClaims' => 0],
    ])->assertJsonPath('data.totalClaims', 0);
});

it('reports the missing mandatory column as a source structure error', function (array $rows): void {
    mockTechnicalNotebookClaimStageRange();
    Sheets::shouldReceive('get')->once()->andReturn(collect($rows));

    $response = $this->getJson(TOTAL_CLAIMS_URI);

    $response->assertInternalServerError()->assertExactJson([
        'status' => 'error',
        'data' => null,
        'message' => 'A coluna ETAPA PLEITO não foi localizada no Caderno Técnico.',
        'code' => 2001,
    ]);
})->with([
    'the request description header is present instead' => [[['PLEITO'], ['PLEITO']]],
    'the source returned no column' => [[]],
]);

it('reports an unavailable source when the technical notebook is unconfigured', function (): void {
    config(['google_sheets.cotec_spreadsheet.sheets' => []]);
    Sheets::shouldReceive('spreadsheet')->never();

    $response = $this->getJson(TOTAL_CLAIMS_URI);

    $response->assertServiceUnavailable()->assertExactJson([
        'status' => 'error',
        'data' => null,
        'message' => 'A fonte do Caderno Técnico está indisponível.',
        'code' => 2002,
    ]);
});

it('reports an unavailable source when the provider cannot serve the notebook', function (int $status, int $attempts): void {
    Sleep::fake();
    mockTechnicalNotebookClaimStageRange($attempts);
    Sheets::shouldReceive('get')->times($attempts)->andThrow(new GoogleServiceException('Provider failure', $status));

    $response = $this->getJson(TOTAL_CLAIMS_URI);

    $response->assertServiceUnavailable()->assertExactJson([
        'status' => 'error',
        'data' => null,
        'message' => 'A fonte do Caderno Técnico está indisponível.',
        'code' => 2002,
    ]);
})->with([
    'notebook missing from the provider' => [404, 1],
    'provider still unavailable after retrying' => [503, 3],
]);

it('reports a source read failure with the existing integration error', function (): void {
    mockTechnicalNotebookClaimStageRange();
    Sheets::shouldReceive('get')->once()->andThrow(new RuntimeException('Provider read failure'));

    $response = $this->getJson(TOTAL_CLAIMS_URI);

    $response->assertInternalServerError()->assertExactJson([
        'status' => 'error',
        'data' => null,
        'message' => 'Falha ao ler os dados da planilha Google.',
        'code' => 1002,
    ]);
});

function mockTechnicalNotebookClaimStageRange(int $attempts = 1): void
{
    Sheets::shouldReceive('spreadsheet')->with('works-panel-test-spreadsheet')->times($attempts)->andReturnSelf();
    Sheets::shouldReceive('sheet')->with("'CADERNO TÉCNICO'")->times($attempts)->andReturnSelf();
    Sheets::shouldReceive('range')->with('Q2:Q')->times($attempts)->andReturnSelf();
}
