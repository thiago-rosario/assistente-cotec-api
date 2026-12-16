<?php

declare(strict_types=1);

use Google\Service\Exception as GoogleServiceException;
use Revolution\Google\Sheets\Facades\Sheets;
use Revolution\Google\Sheets\SheetsClient;

const TOTAL_INVESTED_AMOUNT_URI = '/api/web/financial/total-invested-amount';

beforeEach(function (): void {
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
});

it('returns historical payments from the separately configured workbooks with exact JSend metadata', function (): void {
    $technicalNotebookRows = [
        [19 => 'INSTRUMENTO FIPLAN', 20 => 'STATUS DE OBRA'],
        [12 => '500.000,00', 18 => '00/2021', 19 => '90101.0001.21.0000001-1', 20 => 'SUPRIMIDA'],
        [12 => '600.000,00', 18 => '00/2022', 19 => '90101.0001.21.0000001-1', 20 => 'EM EXECUÇÃO'],
        [12 => '700.000,00', 18 => '00/2023', 19 => '9010100012100000022', 20 => 'CT. RESCINDIDO'],
        [12 => '800.000,00', 18 => '90101.0001.21.0000003-3', 20 => 'INAUGURADA'],
    ];
    $notebookRowsInRange = array_map(static fn (array $row): array => [$row[19] ?? null], $technicalNotebookRows);
    expectFinancialIndicatorNotebookRead($notebookRowsInRange);
    expectFinancialIndicatorFiplanRead([
        fiplanPaidAmountsHeader(),
        ['90101.0001.21.0000001-1', '', '', '', '', '100000', '200000', '300000', '400000', 'R$ 1.234,56'],
        ['90101.0001.21.0000002-2', '', '', '', '', '500000', '600000', '700000', '800000', '10,01'],
        ['90101.0001.21.0000003-3', '', '', '', '', '100', '200', '300', '400', '500'],
    ]);

    $response = $this->getJson(TOTAL_INVESTED_AMOUNT_URI);

    $response->assertOk()->assertExactJson([
        'status' => 'success',
        'data' => [
            'total_invested_amount' => '1244.57',
            'total_invested_amount_formatted' => 'R$ 1.244,57',
            'meta' => [
                'partial_coverage' => false,
                'linked_instruments' => 2,
                'included_instruments' => 2,
                'missing_instruments' => 0,
                'invalid_paid_amounts' => 0,
                'conflicting_paid_amounts' => 0,
            ],
        ],
    ])->assertJsonPath('data.total_invested_amount', '1244.57');
});

it('returns the verified portion with metadata for missing, invalid and conflicting instruments', function (): void {
    expectFinancialIndicatorNotebookRead([
        ['INSTRUMENTO FIPLAN'],
        ['90101.0001.21.0000001-1'],
        ['90101.0001.21.0000002-2'],
        ['90101.0001.21.0000003-3'],
        ['90101.0001.21.0000004-4'],
        ['90101.0001.21.0000005-5'],
    ]);
    expectFinancialIndicatorFiplanRead([
        fiplanPaidAmountsHeader(),
        fiplanPaidAmountRow('90101.0001.21.0000001-1', '123.45'),
        fiplanPaidAmountRow('90101.0001.21.0000002-2', '0,00'),
        ['90101.0001.21.0000004-4'],
        fiplanPaidAmountRow('90101.0001.21.0000005-5', '75,00'),
        fiplanPaidAmountRow('90101.0001.21.0000005-5', '100,00'),
    ]);

    $response = $this->getJson(TOTAL_INVESTED_AMOUNT_URI);

    $response->assertOk()->assertExactJson([
        'status' => 'success',
        'data' => [
            'total_invested_amount' => '123.45',
            'total_invested_amount_formatted' => 'R$ 123,45',
            'meta' => [
                'partial_coverage' => true,
                'linked_instruments' => 5,
                'included_instruments' => 2,
                'missing_instruments' => 1,
                'invalid_paid_amounts' => 1,
                'conflicting_paid_amounts' => 1,
            ],
        ],
    ]);
});

it('distinguishes a zero paid amount from the absence of linked financial records', function (
    array $notebookRows,
    array $financialRows,
    int $linkedInstruments,
    int $includedInstruments,
    int $missingInstruments,
    bool $partialCoverage,
): void {
    expectFinancialIndicatorNotebookRead([['INSTRUMENTO FIPLAN'], ...$notebookRows]);
    expectFinancialIndicatorFiplanRead([fiplanPaidAmountsHeader(), ...$financialRows]);

    $response = $this->getJson(TOTAL_INVESTED_AMOUNT_URI);

    $response->assertOk()->assertExactJson([
        'status' => 'success',
        'data' => [
            'total_invested_amount' => '0.00',
            'total_invested_amount_formatted' => 'R$ 0,00',
            'meta' => [
                'partial_coverage' => $partialCoverage,
                'linked_instruments' => $linkedInstruments,
                'included_instruments' => $includedInstruments,
                'missing_instruments' => $missingInstruments,
                'invalid_paid_amounts' => 0,
                'conflicting_paid_amounts' => 0,
            ],
        ],
    ]);
})->with([
    'linked instrument with a verified zero' => [
        [['90101.0001.21.0000001-1']], [fiplanPaidAmountRow('90101.0001.21.0000001-1', '0,00')], 1, 1, 0, false,
    ],
    'linked instrument and no financial records' => [
        [['90101.0001.21.0000001-1']], [], 1, 0, 1, true,
    ],
    'empty operational references' => [
        [[], [null], ['']], [fiplanPaidAmountRow('90101.0001.21.0000001-1', '23,45')], 0, 0, 0, false,
    ],
]);

it('returns the existing unavailable-source response when the provider cannot find the technical notebook', function (): void {
    expectFinancialIndicatorNotebookRead(new GoogleServiceException('Provider failure', 404));
    Sheets::shouldReceive('spreadsheet')->with('fiplan-test-spreadsheet')->never();

    $response = $this->getJson(TOTAL_INVESTED_AMOUNT_URI);

    $response->assertServiceUnavailable()->assertExactJson([
        'status' => 'error',
        'data' => null,
        'message' => 'A fonte do Caderno Técnico está indisponível.',
        'code' => 2002,
    ]);
});

it('returns the existing integration error contract when reading either source fails', function (bool $failNotebookRead): void {
    $failure = new RuntimeException('Provider read failure');

    if ($failNotebookRead) {
        expectFinancialIndicatorNotebookRead($failure);
        Sheets::shouldReceive('spreadsheet')->with('fiplan-test-spreadsheet')->never();
    } else {
        expectFinancialIndicatorNotebookRead([['INSTRUMENTO FIPLAN'], ['90101.0001.21.0000001-1']]);
        expectFinancialIndicatorFiplanRead($failure);
    }

    $response = $this->getJson(TOTAL_INVESTED_AMOUNT_URI);

    $response->assertInternalServerError()->assertExactJson([
        'status' => 'error',
        'data' => null,
        'message' => 'Falha ao ler os dados da planilha Google.',
        'code' => 1002,
    ]);
})->with([
    'operational source' => [true],
    'financial source' => [false],
]);

it('reports a structural error when the instrument header is missing from the notebook', function (): void {
    expectFinancialIndicatorNotebookRead([['CONTRATO']]);
    Sheets::shouldReceive('spreadsheet')->with('fiplan-test-spreadsheet')->never();

    $response = $this->getJson(TOTAL_INVESTED_AMOUNT_URI);

    $response->assertInternalServerError()
        ->assertJsonPath('status', 'error')
        ->assertJsonPath('data', null)
        ->assertJsonPath('code', 1002)
        ->assertJsonPath('message', 'A coluna INSTRUMENTO FIPLAN é obrigatória no Caderno Técnico.');
});

it('reports a structural error when the FIPLAN paid header is missing', function (): void {
    expectFinancialIndicatorNotebookRead([['INSTRUMENTO FIPLAN'], ['90101.0001.21.0000001-1']]);
    expectFinancialIndicatorFiplanRead([
        fiplanPaidAmountRow('NÚMERO DO INSTRUMENTO', 'VALOR PAGO DIFERENTE'),
        fiplanPaidAmountRow('90101.0001.21.0000001-1', '123.45'),
    ]);

    $response = $this->getJson(TOTAL_INVESTED_AMOUNT_URI);

    $response->assertInternalServerError()
        ->assertJsonPath('status', 'error')
        ->assertJsonPath('data', null)
        ->assertJsonPath('code', 1002)
        ->assertJsonPath('message', 'As colunas NÚMERO DO INSTRUMENTO e VALORES ACUMULADOS PAGO são obrigatórias no FIPLAN.');
});

it('reports a financial source configuration error instead of returning zero', function (): void {
    config(['google_sheets.finance_spreadsheet.spreadsheet_id' => '']);
    expectFinancialIndicatorNotebookRead([['INSTRUMENTO FIPLAN'], ['90101.0001.21.0000001-1']]);

    $response = $this->getJson(TOTAL_INVESTED_AMOUNT_URI);

    $response->assertInternalServerError()
        ->assertJsonPath('status', 'error')
        ->assertJsonPath('data', null)
        ->assertJsonPath('code', 1002)
        ->assertJsonPath('message', 'A fonte FIPLAN está sem configuração de planilha ou aba.');
});

function expectFinancialIndicatorNotebookRead(array|Throwable $result): void
{
    expectFinancialIndicatorSheetRead('notebook-test-spreadsheet', "'CADERNO TÉCNICO'", 'T2:T', $result);
}

function expectFinancialIndicatorFiplanRead(array|Throwable $result): void
{
    expectFinancialIndicatorSheetRead('fiplan-test-spreadsheet', "'FIPLAN'", 'C1:L', $result);
}

function expectFinancialIndicatorSheetRead(string $spreadsheetId, string $sheet, string $range, array|Throwable $result): void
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

/** @return list<mixed> */
function fiplanPaidAmountsHeader(): array
{
    return fiplanPaidAmountRow('NÚMERO DO INSTRUMENTO', 'VALORES ACUMULADOS PAGO');
}

/** @return list<mixed> */
function fiplanPaidAmountRow(string $instrument, mixed $paidAmount): array
{
    return [$instrument, ...array_fill(0, 8, ''), $paidAmount];
}
