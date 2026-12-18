<?php

declare(strict_types=1);

use App\BuildPanel\Application\Interfaces\Adapter\GetClaimsAdapterInterface;
use App\BuildPanel\Application\Interfaces\Usecase\GetClaimsUsecaseInterface;
use App\BuildPanel\Application\Interfaces\Usecase\GetTotalClaimsUsecaseInterface;
use App\BuildPanel\Application\Usecase\GetClaimsUsecase;
use App\BuildPanel\Domain\Repository\ClaimsRepositoryInterface;
use App\BuildPanel\Infra\Adapter\GetClaimsAdapter;
use App\BuildPanel\Infra\Repository\ClaimsGoogleSheetRepository;
use Google\Service\Exception as GoogleServiceException;
use Illuminate\Support\Facades\Log;
use Psr\Log\LoggerInterface;
use Tests\Feature\Financial\FinancialSheetFixture;

const CLAIMS_URI = '/api/web/build-panel/claims';
const CLAIM_CELLS = ['São  Félix', '001.23-4', 'PC - PM', 'CONSTRUÇÃO', '1B-1A', 'Delegacia e Pelotão', 'R$ 2.570.000,15', 'VISTORIADO', '000.87-6', 'COM RESSALVAS', 'SEM INFORMAÇÃO', 12 => 'ILA E OUTORGA', 14 => ' pleito '];

beforeEach(function (): void {
    FinancialSheetFixture::configure();
});

function expectClaimsSheet(array|Throwable $rows): void
{
    $header = ['MUNICÍPIO', 'PROCESSO', 'FORÇA', 'PLEITO', 'TIPOLOGIA', 'OBS. TIPOLOGIA', 'VALOR ESTIMADO', 'VISTORIA', 'RELATÓRIO SEI', 'STATUS DO TERRENO', 'REGULARIZAÇÃO FUNDIÁRIA', 12 => 'AMBIENTAL', 14 => 'ETAPA PLEITO'];
    FinancialSheetFixture::expectRead('notebook-test-spreadsheet', "'CADERNO TÉCNICO'", 'C2:Q', is_array($rows) ? [$header, ...$rows] : $rows);
}

it('resolves independent claims bindings', function (): void {
    expect(app(ClaimsRepositoryInterface::class))->toBeInstanceOf(ClaimsGoogleSheetRepository::class)
        ->and(app(GetClaimsUsecaseInterface::class))->toBeInstanceOf(GetClaimsUsecase::class)
        ->and(app(GetClaimsAdapterInterface::class))->toBeInstanceOf(GetClaimsAdapter::class);
});

it('returns exactly the technical details in one read', function (): void {
    $observation = str_repeat("Descrição  técnica\n", 100).'fim';
    expectClaimsSheet([[5 => $observation] + CLAIM_CELLS]);

    $this->getJson(CLAIMS_URI)->assertOk()->assertExactJson(['status' => 'success', 'data' => [
        'claims' => [[
            'sheet_row' => 3, 'municipality' => 'SÃO FÉLIX', 'force' => 'PC-PM', 'typology' => '1B-1A',
            'typology_observation' => $observation, 'inspection' => 'VISTORIADO', 'land_status' => 'COM RESSALVAS',
            'land_regularization' => 'SEM INFORMAÇÃO', 'environmental' => 'ILA E OUTORGA',
            'sei_process' => '001.23-4', 'sei_report' => '000.87-6', 'estimated_amount' => '2570000.15',
        ]],
        'pagination' => ['current_page' => 1, 'per_page' => 24, 'total' => 1, 'last_page' => 1],
    ]]);
});

it('matches the indicator and keeps repeated items and processes across blank rows', function (): void {
    $rows = [[7, 'I', 'X', '001', 16 => ' pleito '], [], [7, 'I', 'X', '001', 16 => 'PLEITO-PROINFRA'],
        [7, 'I', 'X', 5 => 'PLEITO', 16 => 'LICITADO'], [16 => 'EM LICITAÇÃO'], [5 => 'PLEITO']];
    expectClaimsSheet(array_map(static fn (array $row): array => $row === [] ? [] : array_slice(array_replace(array_fill(0, 17, null), $row), 2), $rows));
    FinancialSheetFixture::expectRead('notebook-test-spreadsheet', "'CADERNO TÉCNICO'", 'Q2:Q', [['ETAPA PLEITO'], ...array_map(static fn (array $row): array => [$row[16] ?? null], $rows)]);

    $response = $this->getJson(CLAIMS_URI)->assertOk()->assertJsonPath('data.pagination.total', 2);
    expect(array_column($response->json('data.claims'), 'sheet_row'))->toBe([3, 5])
        ->and(app(GetTotalClaimsUsecaseInterface::class)->__invoke()->totalClaims)->toBe($response->json('data.pagination.total'));
});

it('matches each normalized exact filter and partial search field', function (string $field, string $value): void {
    expectClaimsSheet([CLAIM_CELLS, ['Outra', '999', 'PM', 4 => '1B', 7 => 'NÃO VISTORIADO', 12 => 'ILA', 14 => 'PLEITO']]);

    $this->getJson(CLAIMS_URI.'?'.http_build_query([$field => $value]))->assertOk()->assertJsonCount(1, 'data.claims')->assertJsonPath('data.claims.0.sheet_row', 3);
})->with([
    ['municipality', 'sao   felix'], ['force', 'pc-pm'], ['typology', '1b-1a'], ['inspection', 'vistoriado'],
    ['land_status', 'com   ressalvas'], ['land_regularization', 'sem informacao'], ['environmental', 'ila e outorga'],
    ['search', 'fel'], ['search', '01.23'], ['search', 'b-1'], ['search', 'pelotao'], ['search', '87-'],
]);

it('combines all filters and search while listing distinct options from all claims', function (): void {
    expectClaimsSheet([CLAIM_CELLS, [0 => 'SÃO FÉLIX', 2 => 'PM', 4 => 2, 14 => 'PLEITO'], [5 => 'Outra'] + CLAIM_CELLS, ['Fora', 14 => 'LICITADO']]);
    $query = ['search' => 'delegacia', 'municipality' => 'sao felix', 'force' => 'pc - pm', 'typology' => '1B-1A', 'inspection' => 'vistoriado',
        'land_status' => 'com ressalvas', 'land_regularization' => 'sem informacao', 'environmental' => 'ila e outorga', 'include_filter_options' => 'true', 'per_page' => 1];

    $this->getJson(CLAIMS_URI.'?'.http_build_query($query))->assertOk()->assertJsonPath('data.pagination.total', 1)
        ->assertJsonPath('data.filter_options', [
            'municipalities' => ['SÃO FÉLIX'], 'forces' => ['PC-PM', 'PM'], 'typologies' => ['1B-1A', '2'], 'inspections' => ['VISTORIADO'],
            'land_statuses' => ['COM RESSALVAS'], 'land_regularizations' => ['SEM INFORMAÇÃO'], 'environmental_options' => ['ILA E OUTORGA'],
        ]);
});

it('orders precise estimates numerically with nulls last and stable ties', function (string $direction, array $expected): void {
    Log::spy();
    app()->instance(LoggerInterface::class, Log::getFacadeRoot());
    expectClaimsSheet(array_map(static fn (mixed $amount): array => [4 => 1, 6 => $amount, 14 => 'PLEITO'], [null, 10, 2, 'inválido', 0, 2, '9007199254740993.01']));
    $claims = $this->getJson(CLAIMS_URI.'?sort_by=estimated_amount&sort_direction='.$direction)->assertOk()->json('data.claims');

    expect(array_column($claims, 'sheet_row'))->toBe($expected)
        ->and(array_column($claims, 'estimated_amount', 'sheet_row'))->toEqual([3 => null, 4 => '10.00', 5 => '2.00', 6 => null, 7 => '0.00', 8 => '2.00', 9 => '9007199254740993.01'])
        ->and($claims[0]['typology'])->toBe('1');
    Log::shouldHaveReceived('warning')->with('build_panel_claims_invalid_estimate', ['sheet_row' => 6])->once();
})->with([['asc', [7, 5, 8, 4, 9, 3, 6]], ['desc', [9, 4, 5, 8, 7, 3, 6]]]);

it('paginates after filtering and sorting with physical row numbers', function (): void {
    expectClaimsSheet([CLAIM_CELLS, ['Z', 2 => 'PM', 14 => 'PLEITO'], [], ['A', 2 => 'PM', 14 => 'PLEITO']]);
    $this->getJson(CLAIMS_URI.'?force=PM&page=2&per_page=1')->assertOk()
        ->assertJsonPath('data.pagination', ['current_page' => 2, 'per_page' => 1, 'total' => 2, 'last_page' => 2])
        ->assertJsonPath('data.claims.0.sheet_row', 4)->assertJsonPath('data.claims.0.environmental', null)
        ->assertJsonPath('data.claims.0.inspection', null)->assertJsonPath('data.claims.0.land_regularization', null);
});

it('returns empty results for ineligible rows or unmatched criteria', function (string $query): void {
    expectClaimsSheet($query === '' ? [[14 => 'LICITADO']] : [CLAIM_CELLS]);
    $this->getJson(CLAIMS_URI.$query)->assertOk()->assertJsonPath('data.claims', [])->assertJsonPath('data.pagination.total', 0);
})->with(['', '?force=PC', '?search=VISTORIADO', '?typology=1B', '?search=delegacia&force=PM']);

it('distinguishes integration failures from empty results', function (int $code, int $status): void {
    expectClaimsSheet(new GoogleServiceException('private', $code));
    $this->getJson(CLAIMS_URI)->assertStatus($status)->assertJsonPath('status', 'error')->assertDontSee('private');
})->with([[404, 503], [403, 500]]);

it('rejects invalid parameters before reading the notebook', function (string $query): void {
    $this->getJson(CLAIMS_URI.'?'.$query)->assertUnprocessable()->assertJsonPath('status', 'fail');
})->with(['force=XX', 'page=0', 'per_page=101', 'per_page=0', 'sort_by=sheet_row', 'sort_direction=invalid', 'include_filter_options=yes', 'search[]=a', 'inspection=Todos', 'municipality[]=a', 'typology[]=a', 'land_status[]=a', 'land_regularization[]=a', 'environmental[]=a']);

it('sorts text columns independently and breaks ties by sheet row', function (string $field, string $direction, array $expected): void {
    expectClaimsSheet([
        ['Água', 2 => 'PM', 4 => '2A', 7 => 'RE-VISTORIAR', 14 => 'PLEITO'],
        ['Bahia', 2 => 'PC', 4 => '1A', 7 => 'VISTORIADO', 14 => 'PLEITO'],
        ['Agua', 2 => 'PM', 4 => '1A', 7 => 'NÃO VISTORIADO', 14 => 'PLEITO'],
    ]);

    $response = $this->getJson(CLAIMS_URI."?sort_by={$field}&sort_direction={$direction}")->assertOk();
    expect(array_column($response->json('data.claims'), 'sheet_row'))->toBe($expected);
})->with([
    ['municipality', 'desc', [4, 3, 5]], ['force', 'asc', [4, 3, 5]],
    ['typology', 'asc', [4, 5, 3]], ['inspection', 'desc', [4, 3, 5]],
]);

it('rejects a missing stage header without exposing spreadsheet identifiers', function (): void {
    FinancialSheetFixture::expectRead('notebook-test-spreadsheet', "'CADERNO TÉCNICO'", 'C2:Q', [
        ['MUNICIPIO', 'PROCESSO', 'FORÇA', 4 => 'TIPOLOGIA', 'OBS. TIPOLOGIA', 'VALOR ESTIMADO', 'VISTORIA', 'RELATÓRIO SEI', 'STATUS DO TERRENO', 'REGULARIZAÇÃO FUNDIÁRIA', 12 => 'AMBIENTAL', 14 => 'PLEITO'],
    ]);

    $this->getJson(CLAIMS_URI)->assertServerError()->assertJsonPath('status', 'error')->assertDontSee('notebook-test-spreadsheet');
});
