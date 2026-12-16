<?php

declare(strict_types=1);

use Google\Service\Exception as GoogleServiceException;
use Revolution\Google\Sheets\Facades\Sheets;
use Tests\Feature\Financial\FinancialSheetFixture;

const TOTAL_ADDENDUM_AMOUNT_URI = '/api/web/financial/total-addendum-amount';

beforeEach(function (): void {
    FinancialSheetFixture::configure();
});

it('reports signed net changes for distinct instruments within the selected forces', function (
    string $query, array $filters, string $amount, string $formatted, string $positive, string $negative,
    int $increases, int $reductions, int $unchanged, int $shared
): void {
    expectAddendumNotebook([
        ['FORÇA', 15 => 'INSTRUMENTO FIPLAN'],
        [' pm ', 15 => '1.0-1'],
        ['PM', 15 => '101'],
        ['PC', 15 => '101'],
        ['PC-PM', 15 => '102'],
        ['PM', 15 => '103'],
        ['PM', 15 => '103'],
        ['PC', 15 => '104'],
        [],
    ]);
    expectAddendumFiplan([
        ['NÚMERO DO INSTRUMENTO', 5 => 'VALOR INICIAL', 6 => 'VALOR ATUAL'],
        ['101', 5 => 'R$ 1.234,56', 6 => '0,00'],
        ['101', 5 => '1234.56', 6 => 0],
        ['102', 5 => '0,10', 6 => '0.20'],
        ['103', 5 => '0.20', 6 => '1.000,21'],
        ['104', 5 => 10, 6 => '10,00'],
        ['105', 5 => 0, 6 => 999],
        [],
    ]);

    $included = $increases + $reductions + $unchanged;
    $this->getJson(TOTAL_ADDENDUM_AMOUNT_URI.$query)->assertOk()->assertExactJson([
        'status' => 'success',
        'data' => [
            'total_addendum_amount' => $amount,
            'total_addendum_amount_formatted' => $formatted,
            'total_positive_variation' => $positive,
            'total_negative_variation' => $negative,
            'meta' => [
                'applied_filters' => ['force' => $filters],
                'partial_coverage' => false,
                'linked_instruments' => $included + $shared,
                'included_instruments' => $included,
                'missing_instruments' => 0,
                'instruments_with_positive_variation' => $increases,
                'instruments_with_negative_variation' => $reductions,
                'instruments_without_variation' => $unchanged,
                'invalid_initial_amounts' => 0,
                'invalid_current_amounts' => 0,
                'conflicting_initial_amounts' => 0,
                'conflicting_current_amounts' => 0,
                'excluded_shared_instruments' => $shared,
                'excluded_shared_addendum_amount' => $shared ? '-1234.56' : '0.00',
            ],
        ],
    ]);
})->with([
    ['', [], '-234.45', '-R$ 234,45', '1000.11', '-1234.56', 2, 1, 1, 0],
    ['?force=PM', ['PM'], '1000.01', 'R$ 1.000,01', '1000.01', '0.00', 1, 0, 0, 1],
    ['?force=PC', ['PC'], '0.00', 'R$ 0,00', '0.00', '0.00', 0, 0, 1, 1],
    ['?force=%20pc%20-%20pm', ['PC-PM'], '0.10', 'R$ 0,10', '0.10', '0.00', 1, 0, 0, 0],
    ['?force[]=pm&force[]=%20PC&force[]=PM', ['PM', 'PC'], '-234.55', '-R$ 234,55', '1000.01', '-1234.56', 1, 1, 1, 0],
    ['?force=SSP', ['SSP'], '0.00', 'R$ 0,00', '0.00', '0.00', 0, 0, 0, 0],
]);

it('rejects malformed filters before reading sheets', function (string $query): void {
    Sheets::shouldReceive('spreadsheet')->never();
    $this->getJson(TOTAL_ADDENDUM_AMOUNT_URI.'?'.$query)->assertUnprocessable()->assertJsonPath('status', 'fail');
})->with(['force', 'force=', 'force=%20', 'force[]=', 'force=XYZ', 'force[]=PM&force[]=X', 'force[]=PC&force[]=', 'force[][]=PM', 'force=PC,PM']);

it('propagates notebook failures', function (array|Throwable $rows, int $status): void {
    expectAddendumNotebook($rows);
    $this->getJson(TOTAL_ADDENDUM_AMOUNT_URI)->assertStatus($status)->assertJsonPath('status', 'error')->assertJsonPath('data', null);
})->with([
    [new GoogleServiceException('Unavailable', 404), 503],
    [[[15 => 'INSTRUMENTO FIPLAN']], 500],
    [[['FORÇA']], 500],
]);

it('propagates FIPLAN failures', function (array|Throwable $rows): void {
    expectAddendumNotebook([['FORÇA', 15 => 'INSTRUMENTO FIPLAN'], ['PM', 15 => '1']]);
    expectAddendumFiplan($rows);
    $this->getJson(TOTAL_ADDENDUM_AMOUNT_URI)->assertInternalServerError()->assertJsonPath('status', 'error')->assertJsonPath('code', 1002);
})->with([
    [new GoogleServiceException('Unavailable', 404)],
    [[['NÚMERO DO INSTRUMENTO', 6 => 'VALOR ATUAL']]],
    [[[5 => 'VALOR INICIAL', 6 => 'VALOR ATUAL']]],
    [[['NÚMERO DO INSTRUMENTO', 5 => 'VALOR INICIAL']]],
]);

function expectAddendumNotebook(array|Throwable $rows): void
{
    FinancialSheetFixture::expectRead('notebook-test-spreadsheet', "'CADERNO TÉCNICO'", 'E2:T', $rows);
}

function expectAddendumFiplan(array|Throwable $rows): void
{
    FinancialSheetFixture::expectRead('fiplan-test-spreadsheet', "'FIPLAN'", 'C1:I', $rows);
}
