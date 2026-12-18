<?php

declare(strict_types=1);

use App\BuildPanel\Application\Interfaces\Adapter\GetWorksAdapterInterface;
use App\BuildPanel\Application\Interfaces\Usecase\GetWorksUsecaseInterface;
use App\BuildPanel\Application\Usecase\GetWorksUsecase;
use App\BuildPanel\Domain\Repository\WorksRepositoryInterface;
use App\BuildPanel\Infra\Adapter\GetWorksAdapter;
use App\BuildPanel\Infra\Repository\WorksGoogleSheetRepository;
use Google\Service\Exception as GoogleServiceException;
use Illuminate\Support\Facades\Log;
use Psr\Log\LoggerInterface;
use Tests\Feature\Financial\FinancialSheetFixture;

const WORKS_URI = '/api/web/build-panel/works';

beforeEach(function (): void {
    FinancialSheetFixture::configure();
    config(['google_sheets.cotec_spreadsheet.sheets.3' => ['key' => 'pesquisa', 'name' => 'PESQUISA']]);
});

function expectWorksSheets(array|Throwable $works, array|Throwable $finance = [], array|Throwable $territories = []): void
{
    $header = ['ITEM', 'ETAPA', 'MUNICIPIO', 4 => 'FORÇA', 16 => 'ETAPA PLEITO', 'SEI LICITAÇÃO', 'CONTRATO', 'INSTRUMENTO FIPLAN', 'STATUS DE OBRA'];
    FinancialSheetFixture::expectRead('notebook-test-spreadsheet', "'CADERNO TÉCNICO'", 'A2:U', is_array($works) ? [$header, ...$works] : $works);
    if ($works instanceof Throwable) {
        return;
    }
    FinancialSheetFixture::expectRead('notebook-test-spreadsheet', "'PESQUISA'", 'A2:C', is_array($territories) ? [['Município', 2 => 'Território de Identidade'], ...$territories] : $territories);
    if ($territories instanceof Throwable) {
        return;
    }
    FinancialSheetFixture::expectRead('fiplan-test-spreadsheet', "'FIPLAN'", 'C1:L', is_array($finance) ? [['NÚMERO DO INSTRUMENTO', 6 => 'VALOR ATUAL', 9 => 'VALORES ACUMULADOS PAGO'], ...$finance] : $finance);
}

it('resolves the independent works dependencies', function (): void {
    expect(app(WorksRepositoryInterface::class))->toBeInstanceOf(WorksGoogleSheetRepository::class)
        ->and(app(GetWorksUsecaseInterface::class))->toBeInstanceOf(GetWorksUsecase::class)
        ->and(app(GetWorksAdapterInterface::class))->toBeInstanceOf(GetWorksAdapter::class);
});

it('returns only awarded rows with the exact contract and precise negative balances', function (): void {
    Log::spy();
    app()->instance(LoggerInterface::class, Log::getFacadeRoot());
    expectWorksSheets([
        [1, 'I', 'Salvador', 4 => 'PM', 16 => ' licitado ', '020.01', '025/2021', '00.1-2'],
        [2, 16 => 'PLEITO'], [3, 16 => 'PLEITO-PROINFRA'], [4, 16 => 'EM LICITAÇÃO'], [5, 16 => null],
    ], [['0012', 6 => '9007199254740993.01', 9 => '9007199254740993.02'], ['0012', 6 => '9007199254740993.01', 9 => '9007199254740993.02']]);

    $this->getJson(WORKS_URI)->assertOk()->assertExactJson(['status' => 'success', 'data' => [
        'works' => [['item' => 1, 'municipality' => 'SALVADOR', 'force' => 'PM', 'contract' => '025/2021', 'sei_bidding' => '020.01', 'build_status' => null,
            'current_amount' => '9007199254740993.01', 'paid_amount' => '9007199254740993.02', 'balance' => '-0.01']],
        'municipalities' => [['municipality' => 'SALVADOR', 'total_works' => 1]],
        'pagination' => ['current_page' => 1, 'per_page' => 24, 'total' => 1, 'last_page' => 1],
    ]]);
    Log::shouldHaveReceived('warning')->with('works_negative_balances', ['instrument_numbers' => ['0012']])->once();
});

it('retains repeated items and contracts and detects shared instruments before filtering', function (): void {
    Log::spy();
    app()->instance(LoggerInterface::class, Log::getFacadeRoot());
    expectWorksSheets([
        [1, 'I', 'A', 16 => 'LICITADO', 'sei', '01', '1-2'],
        [1, 'I', 'B', 16 => 'LICITADO', 'sei', '01', '12'],
        [1, 'I', 'C', 16 => 'LICITADO', 'sei', '01', '13'],
    ], [['12', 6 => 200, 9 => 50], ['13', 6 => 100, 9 => 20]]);
    $this->getJson(WORKS_URI.'?municipality=A')->assertOk()->assertJsonCount(1, 'data.works')
        ->assertJsonPath('data.works.0.current_amount', null)->assertJsonPath('data.works.0.paid_amount', null)->assertJsonPath('data.works.0.balance', null);
    Log::shouldHaveReceived('warning')->with('works_shared_instruments', ['instrument_numbers' => ['12']])->once();
});

it('keeps unavailable and conflicting metrics independent', function (): void {
    expectWorksSheets([
        [1, 16 => 'LICITADO'], [2, 16 => 'LICITADO', 19 => '99'], [3, 16 => 'LICITADO', 19 => '3'], [4, 16 => 'LICITADO', 19 => '4'],
        [5, 16 => 'LICITADO', 19 => '5'], [6, 16 => 'LICITADO', 19 => 'bad'],
    ], [['3', 6 => 'x', 9 => 0], ['4', 6 => 'R$ 1.000,20', 9 => 'bad'], ['5', 6 => 10, 9 => 1], ['5', 6 => 20, 9 => 1], ['bad', 6 => 10, 9 => 1]]);
    $rows = $this->getJson(WORKS_URI)->assertOk()->assertJsonPath('data.municipalities', [])->json('data.works');
    expect(array_column($rows, 'current_amount'))->toBe([null, null, null, '1000.20', null, null])
        ->and(array_column($rows, 'paid_amount'))->toBe([null, null, '0.00', null, '1.00', null])
        ->and(array_column($rows, 'balance'))->toBe(array_fill(0, 6, null));
});

it('matches normalized exact filters and partial search across all six fields', function (array $params): void {
    expectWorksSheets([
        [12, 'SEM ETAPA', ' Ilhéus ', 4 => ' pc - pm ', 16 => 'LICITADO', '020.4487', '001/2021', '1', 'EM EXECUÇÃO'],
        [2, 'I', 'Salvador', 4 => 'PM', 16 => 'LICITADO', '100', '1/2021', '2', 'CONCLUÍDA'],
    ], [], [['ILHEUS', 2 => 'Litoral   Sul']]);
    $this->getJson(WORKS_URI.'?'.http_build_query($params))->assertOk()->assertJsonCount(1, 'data.works')
        ->assertJsonPath('data.works.0.item', 12)->assertJsonPath('data.municipalities', [['municipality' => 'ILHÉUS', 'total_works' => 1]]);
})->with([
    [['municipality' => 'ilheus']], [['force' => 'pc-pm']], [['contract' => '001/2021']], [['stage' => 'sem etapa']],
    [['territory' => 'litoral sul']], [['build_status' => 'em   execucao']],
    [['search' => 'ilhé']], [['search' => 'EXECu']], [['search' => '12']], [['search' => '448']], [['search' => '001/']], [['search' => 'PC-']],
    [['municipality' => 'ilheus', 'force' => 'PC-PM', 'stage' => 'SEM ETAPA', 'contract' => '001/2021', 'territory' => 'Litoral Sul', 'build_status' => 'EM EXECUÇÃO', 'search' => 'PM']],
]);

it('keeps the complete map and options across pages with stable repeated items', function (): void {
    foreach ([1 => '01', 2 => '02', 3 => '03'] as $page => $contract) {
        expectWorksSheets([
            [10, 'II', 'Ilhéus', 4 => 'PM', 16 => 'LICITADO', 18 => '03', 20 => 'ENTREGUE'],
            [2, 'I', 'Teixeira  de Freitas', 4 => 'PM', 16 => 'LICITADO', 18 => '01'],
            [2, 'I', 'TEIXEIRA DE FREITAS', 4 => 'PM', 16 => 'LICITADO', 18 => '02'],
            [4, 'III', 'Salvador', 4 => 'PC-PM', 16 => 'LICITADO', 18 => '04', 20 => 'PENDÊNCIA'],
            [5, 'IV', 'X', 4 => 'PC', 16 => 'PLEITO'],
        ], [], [['ILHEUS', 2 => 'Sul'], ['Salvador', 2 => 'Metropolitano']]);
        $this->getJson(WORKS_URI."?include_filter_options=true&force=pm&per_page=1&page={$page}")->assertOk()
            ->assertJsonPath('data.works.0.contract', $contract)
            ->assertJsonPath('data.pagination', ['current_page' => $page, 'per_page' => 1, 'total' => 3, 'last_page' => 3])
            ->assertJsonPath('data.municipalities', [['municipality' => 'ILHÉUS', 'total_works' => 1], ['municipality' => 'TEIXEIRA DE FREITAS', 'total_works' => 2]])
            ->assertJsonPath('data.filter_options', [
                'stages' => ['II', 'I', 'III'], 'contracts' => ['03', '01', '02', '04'], 'municipalities' => ['ILHÉUS', 'TEIXEIRA DE FREITAS', 'SALVADOR'],
                'territories' => ['Sul', 'Metropolitano'], 'forces' => ['PM', 'PC-PM'], 'build_statuses' => ['ENTREGUE', 'PENDÊNCIA'],
            ]);
    }
});

it('sorts amounts numerically with nulls last', function (string $field, string $direction, array $items): void {
    expectWorksSheets([[3, 16 => 'LICITADO'], [1, 16 => 'LICITADO', 19 => '1'], [2, 16 => 'LICITADO', 19 => '2']],
        [['1', 6 => '10.20', 9 => '0.10'], ['2', 6 => '2.00', 9 => '11.00']]);
    $rows = $this->getJson(WORKS_URI."?sort_by={$field}&sort_direction={$direction}")->assertOk()->json('data.works');
    expect(array_column($rows, 'item'))->toBe($items);
})->with([['balance', 'desc', [1, 2, 3]], ['current_amount', 'asc', [2, 1, 3]], ['paid_amount', 'desc', [2, 1, 3]]]);

it('returns an empty page for incompatible filters or ambiguous territory', function (string $query): void {
    expectWorksSheets([[1, 'I', 'A', 4 => 'PM', 16 => 'LICITADO'], [2, 'I', 'B', 4 => 'PC', 16 => 'LICITADO']], [], [['A', 2 => 'Sul'], ['a', 2 => 'Norte']]);
    $this->getJson(WORKS_URI.'?'.$query)->assertOk()->assertJsonPath('data.works', [])->assertJsonPath('data.municipalities', [])
        ->assertJsonPath('data.pagination.total', 0)->assertJsonMissingPath('data.filter_options');
})->with(['search=A&force=PC', 'territory=Sul', 'stage=I&municipality=B&force=PM', 'contract=01&include_filter_options=false']);

it('rejects invalid query parameters', function (string $query): void {
    $this->getJson(WORKS_URI.'?'.$query)->assertUnprocessable()->assertJsonPath('status', 'fail');
})->with(['per_page=101', 'per_page=0', 'page=0', 'page=1.5', 'search[]=a', 'stage=Todos', 'force=xx', 'build_status=xx', 'sort_by=instrument', 'sort_direction=up', 'include_filter_options=x', 'contract[]=1', 'municipality=Todos', 'territory=']);

it('propagates integration failures', function (string $source, int $status): void {
    $error = new GoogleServiceException('unavailable', 503);
    expectWorksSheets($source === 'notebook' ? $error : [], $source === 'finance' ? $error : [], $source === 'territories' ? $error : []);
    $this->getJson(WORKS_URI)->assertStatus($status)->assertJsonPath('status', 'error');
})->with([['notebook', 503], ['finance', 500], ['territories', 500]]);

it('rejects a missing notebook header instead of reporting no works', function (): void {
    FinancialSheetFixture::expectRead('notebook-test-spreadsheet', "'CADERNO TÉCNICO'", 'A2:U', [['ITEM']]);
    $this->getJson(WORKS_URI)->assertServerError()->assertJsonPath('status', 'error');
});

it('uses the source order for tied balances and preserves repeated identifiers', function (): void {
    expectWorksSheets([
        [7, 'VII', 'A', 16 => 'LICITADO', 'xyz', '001', '01', 'SUPRIMIDA'],
        [7, 'VII', 'B', 16 => 'LICITADO', 'xyz', '001', '02', 'CT. RESCINDIDO'],
        [2, 'II', 'C', 16 => 'LICITADO', 19 => '03', 20 => 'INAUGURADA'],
    ], [['01', 6 => '0,30', 9 => '0,20'], ['02', 6 => '0.10', 9 => 0], ['03', 6 => '1.00', 9 => '0.10']]);

    $rows = $this->getJson(WORKS_URI.'?sort_by=balance&sort_direction=desc')->assertOk()->json('data.works');
    expect(array_column($rows, 'municipality'))->toBe(['C', 'A', 'B'])
        ->and(array_column($rows, 'balance'))->toBe(['0.90', '0.10', '0.10']);
});

it('keeps the summary on pages beyond the last and does not approximate municipality names', function (): void {
    expectWorksSheets([[1, 'I', 'Salvador', 16 => 'LICITADO']], [], [['Salvador Norte', 2 => 'Sul']]);
    $this->getJson(WORKS_URI.'?page=99&include_filter_options=1')->assertOk()
        ->assertJsonPath('data.works', [])
        ->assertJsonPath('data.pagination.total', 1)
        ->assertJsonPath('data.municipalities', [['municipality' => 'SALVADOR', 'total_works' => 1]])
        ->assertJsonPath('data.filter_options.territories', []);
});
