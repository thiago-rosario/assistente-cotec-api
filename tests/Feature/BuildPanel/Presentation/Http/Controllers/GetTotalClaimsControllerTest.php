<?php

declare(strict_types=1);

use App\Models\User;
use Google\Service\Exception as GoogleServiceException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Sleep;
use Revolution\Google\Sheets\Facades\Sheets;

pest()->use(LazilyRefreshDatabase::class);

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

it('requires authentication before querying the technical notebook', function (): void {
    Sheets::shouldReceive('spreadsheet')->never();

    $response = $this->getJson('/api/web/build-panel/overview/pleas');

    $response->assertUnauthorized();
});

it('returns only the total of qualifying source rows for a valid bearer token', function (): void {
    $token = User::factory()->create()->createToken('build-panel-test')->plainTextToken;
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

    $response = $this->withToken($token)->getJson('/api/web/build-panel/overview/pleas');

    $response->assertOk()->assertExactJson([
        'status' => 'success',
        'data' => ['total_pleas' => 3],
    ])->assertJsonPath('data.total_pleas', 3);
});

it('returns zero when the valid source has no operational rows', function (): void {
    $this->actingAs(User::factory()->make(), 'sanctum');
    mockTechnicalNotebookClaimStageRange();
    Sheets::shouldReceive('get')->once()->andReturn(collect([['ETAPA PLEITO']]));

    $response = $this->getJson('/api/web/build-panel/overview/pleas');

    $response->assertOk()->assertExactJson([
        'status' => 'success',
        'data' => ['total_pleas' => 0],
    ])->assertJsonPath('data.total_pleas', 0);
});

it('reports the missing mandatory column as a source structure error', function (array $rows): void {
    $this->actingAs(User::factory()->make(), 'sanctum');
    mockTechnicalNotebookClaimStageRange();
    Sheets::shouldReceive('get')->once()->andReturn(collect($rows));

    $response = $this->getJson('/api/web/build-panel/overview/pleas');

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
    $this->actingAs(User::factory()->make(), 'sanctum');
    config(['google_sheets.cotec_spreadsheet.sheets' => []]);
    Sheets::shouldReceive('spreadsheet')->never();

    $response = $this->getJson('/api/web/build-panel/overview/pleas');

    $response->assertServiceUnavailable()->assertExactJson([
        'status' => 'error',
        'data' => null,
        'message' => 'A fonte do Caderno Técnico está indisponível.',
        'code' => 2002,
    ]);
});

it('reports an unavailable source when the provider cannot serve the notebook', function (int $status, int $attempts): void {
    $this->actingAs(User::factory()->make(), 'sanctum');
    Sleep::fake();
    mockTechnicalNotebookClaimStageRange($attempts);
    Sheets::shouldReceive('get')->times($attempts)->andThrow(new GoogleServiceException('Provider failure', $status));

    $response = $this->getJson('/api/web/build-panel/overview/pleas');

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
    $this->actingAs(User::factory()->make(), 'sanctum');
    mockTechnicalNotebookClaimStageRange();
    Sheets::shouldReceive('get')->once()->andThrow(new RuntimeException('Provider read failure'));

    $response = $this->getJson('/api/web/build-panel/overview/pleas');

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
