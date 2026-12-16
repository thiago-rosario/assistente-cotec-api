<?php

declare(strict_types=1);

use Google\Service\Exception as GoogleServiceException;
use Revolution\Google\Sheets\Facades\Sheets;
use Tests\Feature\Financial\FinancialSheetFixture;

const TOTAL_INITIAL_AMOUNT_URI = '/api/web/financial/total-initial-amount';

beforeEach(function (): void {
    FinancialSheetFixture::configure();
});

it('consolidates only linked initial amounts and reports the selected scope', function (string $query, array $filters, string $amount, string $formatted, int $included, int $shared): void {
    expectInitialNotebook([
        ['FORÇA', 15 => 'INSTRUMENTO FIPLAN'],
        [' pm ', 15 => '1.0-1'],
        ['PM', 15 => '101'],
        ['PC', 15 => '101'],
        ['PC-PM', 15 => '102'],
        ['PM', 15 => '103'],
        [],
    ]);
    expectInitialFiplan([
        ['NÚMERO DO INSTRUMENTO', 5 => 'VALOR INICIAL'],
        ['101', 5 => 'R$ 1.234,56'],
        ['101', 5 => '1234.56'],
        ['102', 5 => '0,10'],
        ['103', 5 => '0.20'],
        ['104', 5 => 999],
    ]);

    $this->getJson(TOTAL_INITIAL_AMOUNT_URI.$query)->assertOk()->assertExactJson([
        'status' => 'success',
        'data' => [
            'total_initial_amount' => $amount,
            'total_initial_amount_formatted' => 'R$ '.$formatted,
            'meta' => [
                'applied_filters' => ['force' => $filters],
                'partial_coverage' => false,
                'linked_instruments' => $included + $shared,
                'included_instruments' => $included,
                'missing_instruments' => 0,
                'invalid_initial_amounts' => 0,
                'conflicting_initial_amounts' => 0,
                'excluded_shared_instruments' => $shared,
                'excluded_shared_initial_amount' => $shared ? '1234.56' : '0.00',
            ],
        ],
    ]);
})->with([
    ['', [], '1234.86', '1.234,86', 3, 0],
    ['?force=PM', ['PM'], '0.20', '0,20', 1, 1],
    ['?force=PC', ['PC'], '0.00', '0,00', 0, 1],
    ['?force=%20pc%20-%20pm', ['PC-PM'], '0.10', '0,10', 1, 0],
    ['?force[]=pm&force[]=%20PC&force[]=PM', ['PM', 'PC'], '1234.76', '1.234,76', 2, 0],
    ['?force=SSP', ['SSP'], '0.00', '0,00', 0, 0],
]);

it('selects only works of a valid force', function (string $force): void {
    expectInitialNotebook([['FORÇA', 15 => 'INSTRUMENTO FIPLAN'], [$force, 15 => '1'], [$force, 15 => '1'], ['unknown', 15 => '2']]);
    expectInitialFiplan([['NÚMERO DO INSTRUMENTO', 5 => 'VALOR INICIAL'], ['1', 5 => 7], ['2', 5 => 99]]);
    $this->getJson(TOTAL_INITIAL_AMOUNT_URI.'?force='.$force)->assertOk()->assertJsonPath('data.total_initial_amount', '7.00');
})->with(['PC-PM', 'PC', 'PM', 'CBM', 'DPT', 'SSP']);

it('counts shared instruments with incomplete financial coverage without estimating their value', function (): void {
    expectInitialNotebook([
        ['FORÇA', 15 => 'INSTRUMENTO FIPLAN'],
        ['PM', 15 => '1'],
        ['PC', 15 => '1'],
        ['PM', 15 => '2'],
        ['PC', 15 => '2'],
        ['SSP', 15 => '3'],
    ]);
    expectInitialFiplan([['NÚMERO DO INSTRUMENTO', 5 => 'VALOR INICIAL'], ['2', 5 => '10,50']]);

    $this->getJson(TOTAL_INITIAL_AMOUNT_URI.'?force=PM')->assertOk()
        ->assertJsonPath('data.total_initial_amount', '0.00')
        ->assertJsonPath('data.meta.partial_coverage', true)
        ->assertJsonPath('data.meta.linked_instruments', 2)
        ->assertJsonPath('data.meta.missing_instruments', 1)
        ->assertJsonPath('data.meta.excluded_shared_instruments', 2)
        ->assertJsonPath('data.meta.excluded_shared_initial_amount', '10.50');
});

it('rejects malformed filters before reading sheets', function (string $query): void {
    Sheets::shouldReceive('spreadsheet')->never();
    $this->getJson(TOTAL_INITIAL_AMOUNT_URI.'?'.$query)->assertUnprocessable()->assertJsonPath('status', 'fail');
})->with(['force', 'force=', 'force=%20', 'force[]=', 'force=XYZ', 'force[]=PM&force[]=X', 'force[]=PC&force[]=', 'force[][]=PM', 'force=PC,PM']);

it('propagates notebook failures', function (array|Throwable $rows, int $status): void {
    expectInitialNotebook($rows);
    $this->getJson(TOTAL_INITIAL_AMOUNT_URI)->assertStatus($status)->assertJsonPath('status', 'error')->assertJsonPath('data', null);
})->with([
    [new GoogleServiceException('Unavailable', 404), 503],
    [[[15 => 'INSTRUMENTO FIPLAN']], 500],
    [[['FORÇA']], 500],
]);

it('propagates FIPLAN failures', function (array|Throwable $rows): void {
    expectInitialNotebook([['FORÇA', 15 => 'INSTRUMENTO FIPLAN'], ['PM', 15 => '1']]);
    expectInitialFiplan($rows);
    $this->getJson(TOTAL_INITIAL_AMOUNT_URI)->assertInternalServerError()->assertJsonPath('status', 'error')->assertJsonPath('code', 1002);
})->with([
    [new GoogleServiceException('Unavailable', 404)],
    [[['NÚMERO DO INSTRUMENTO', 5 => 'VALOR ATUAL']]],
    [[[5 => 'VALOR INICIAL']]],
]);

function expectInitialNotebook(array|Throwable $rows): void
{
    FinancialSheetFixture::expectRead('notebook-test-spreadsheet', "'CADERNO TÉCNICO'", 'E2:T', $rows);
}

function expectInitialFiplan(array|Throwable $rows): void
{
    FinancialSheetFixture::expectRead('fiplan-test-spreadsheet', "'FIPLAN'", 'C1:H', $rows);
}
