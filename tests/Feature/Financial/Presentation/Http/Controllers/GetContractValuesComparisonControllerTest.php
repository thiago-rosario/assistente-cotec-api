<?php

declare(strict_types=1);

use Google\Service\Exception as GoogleServiceException;
use Illuminate\Support\Facades\Log;
use Psr\Log\LoggerInterface;
use Tests\Feature\Financial\FinancialSheetFixture;

const CONTRACT_VALUES_URI = '/api/web/build-panel/indicators/contract-values';

beforeEach(function (): void {
    FinancialSheetFixture::configure();
});

function expectContractNotebook(array|Throwable $rows): void
{
    FinancialSheetFixture::expectRead('notebook-test-spreadsheet', "'CADERNO TÉCNICO'", 'S2:T', $rows);
}

function expectContractFiplan(array|Throwable $rows): void
{
    FinancialSheetFixture::expectRead('fiplan-test-spreadsheet', "'FIPLAN'", 'C1:I', $rows);
}

it('resolves the comparison through the container and returns only ordered contract totals', function (): void {
    Log::spy();
    app()->instance(LoggerInterface::class, Log::getFacadeRoot());
    expectContractNotebook([
        ['CONTRATO', 'INSTRUMENTO FIPLAN'],
        ['025/2021', ''], ['01/2020', '301'], ['025/2021', '1-01'], ['025/2021', '101'],
        ['025/2021', '102'], ['025/2021', '999'], ['025/2021', '103'], ['01/2020', '103'],
        ['02/2022'], ['03/2022', '104'], ['04/2022', '105'], ['05/2022', '106'],
        ['06/2022', '107'], ['07/2022', '108'], ['-', '101'], [null, '102'],
    ]);
    expectContractFiplan([
        ['NÚMERO DO INSTRUMENTO', 5 => 'VALOR INICIAL', 6 => 'VALOR ATUAL'],
        ['101', 5 => '0,10', 6 => '1,01'], ['101', 5 => '0.10', 6 => '1.01'],
        ['102', 5 => '0.20', 6 => '2.02'], ['103', 5 => 100, 6 => 200],
        ['301', 5 => 0, 6 => 0], ['104', 5 => 1, 6 => 2], ['104', 5 => 3, 6 => 2],
        ['105', 5 => 4, 6 => 5], ['105', 5 => 4, 6 => 6], ['106', 5 => 'x', 6 => 7],
        ['107', 5 => 8, 6 => 'x'], ['108', 5 => 'x'],
    ]);
    $this->getJson(CONTRACT_VALUES_URI)->assertOk()->assertExactJson([
        'status' => 'success', 'data' => ['contracts' => [
            ['contract' => '025/2021', 'initial_amount' => '0.30', 'current_amount' => '3.03'],
            ['contract' => '01/2020', 'initial_amount' => '0.00', 'current_amount' => '0.00'],
            ['contract' => '02/2022', 'initial_amount' => null, 'current_amount' => null],
            ['contract' => '03/2022', 'initial_amount' => null, 'current_amount' => '2.00'],
            ['contract' => '04/2022', 'initial_amount' => '4.00', 'current_amount' => null],
            ['contract' => '05/2022', 'initial_amount' => null, 'current_amount' => '7.00'],
            ['contract' => '06/2022', 'initial_amount' => '8.00', 'current_amount' => null],
            ['contract' => '07/2022', 'initial_amount' => null, 'current_amount' => null],
        ]],
    ]);
    foreach (['shared_instrument' => 1, 'missing_instrument' => 1, 'conflicting_amount' => 2, 'invalid_amount' => 4] as $warning => $count) {
        Log::shouldHaveReceived('warning')->with('financial_contract_values_'.$warning, Mockery::type('array'))->times($count);
    }
});

it('reports contract source failures', function (bool $notebook, int $status): void {
    $failure = new GoogleServiceException('Unavailable', 404);
    expectContractNotebook($notebook ? $failure : [['CONTRATO', 'INSTRUMENTO FIPLAN'], ['1/2021', '101']]);
    if (! $notebook) {
        expectContractFiplan($failure);
    }
    $this->getJson(CONTRACT_VALUES_URI)->assertStatus($status)->assertJsonPath('status', 'error');
})->with([[true, 503], [false, 500]]);
