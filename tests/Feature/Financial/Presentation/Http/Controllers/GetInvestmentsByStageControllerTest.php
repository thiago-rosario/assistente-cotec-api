<?php

declare(strict_types=1);
use Illuminate\Support\Facades\Log;
use Psr\Log\LoggerInterface;
use Tests\Feature\Financial\FinancialSheetFixture;

const STAGES_URI = '/api/web/financial/investments-by-stage';

it('allocates distinct instruments only to unambiguous stages and complete force selections', function (string $query, string $shared, string $joint): void {
    FinancialSheetFixture::configure();
    $this->app->instance(LoggerInterface::class, Log::spy());
    FinancialSheetFixture::expectRead('notebook-test-spreadsheet', "'CADERNO TÉCNICO'", 'B2:T', [
        ['ETAPA', 3 => 'FORÇA', 18 => 'INSTRUMENTO FIPLAN'],
        [' i ', 3 => 'PM', 18 => '1'], ['I', 3 => 'PM', 18 => '1'],
        ['II', 3 => 'PM', 18 => '2'], ['II', 3 => 'PC', 18 => '2'],
        ['III', 3 => 'PM', 18 => '3'], ['IV', 3 => 'PM', 18 => '3'],
        ['sem   etapa', 3 => 'PC-PM', 18 => '4'], ['VIII', 3 => 'PM', 18 => '5'], [null, 3 => 'PM', 18 => '6'],
        ['V', 3 => 'PM', 18 => '7'], ['VI', 3 => 'PM', 18 => '8'],
    ]);
    FinancialSheetFixture::expectRead('fiplan-test-spreadsheet', "'FIPLAN'", 'C1:L', [
        ['NÚMERO DO INSTRUMENTO', 5 => 'VALOR INICIAL', 'VALOR ATUAL', 9 => 'VALORES ACUMULADOS PAGO'],
        ['1', 5 => '10,11', '9,10', 9 => '10,20'], ['1', 5 => '10.11', '9.10', 9 => '10.20'],
        ['2', 5 => 20, 21, 9 => 3], ['3', 5 => 30, 31, 9 => 3], ['4', 5 => 40, 41, 9 => 3],
        ['5', 5 => 50, 51, 9 => 3], ['6', 5 => 60, 61, 9 => 3],
        ['7', 5 => 'invalid', 71, 9 => 3], ['7', 5 => 'invalid', 72, 9 => 3],
    ]);
    $data = $this->getJson(STAGES_URI.$query)->assertOk()->assertJsonPath('status', 'success')->json('data');
    expect(array_column($data, 'stage'))->toBe(['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'SEM ETAPA'])
        ->and(array_column($data, 'total_current_amount'))->toBe(['9.10', $shared, '0.00', '0.00', '0.00', '0.00', '0.00', $joint])
        ->and($data[0])->toEqual([
            'stage' => 'I', 'stage_label' => 'Etapa I',
            'total_initial_amount' => '10.11', 'total_initial_amount_formatted' => 'R$ 10,11',
            'total_current_amount' => '9.10', 'total_current_amount_formatted' => 'R$ 9,10',
            'total_addendum_amount' => '-1.01', 'total_addendum_amount_formatted' => '-R$ 1,01',
            'total_invested_amount' => '10.20', 'total_invested_amount_formatted' => 'R$ 10,20',
            'total_amount_to_pay' => '-1.10', 'total_amount_to_pay_formatted' => '-R$ 1,10']);
    Log::shouldHaveReceived('warning')->with('financial_stage_unallocated', Mockery::on(fn (array $context): bool => $context['amounts']['total_current_amount'] === '31.00'))->once();
})->with([['', '21.00', '41.00'], ['?force=PM', '0.00', '0.00'], ['?force[]=PM&force[]=PC&force[]=pm', '21.00', '0.00']]);

it('rejects invalid investment forces', function (): void {
    $this->getJson(STAGES_URI.'?force=bad')->assertUnprocessable();
});

it('reports missing FIPLAN columns instead of returning zero investments', function (): void {
    FinancialSheetFixture::configure();
    FinancialSheetFixture::expectRead('notebook-test-spreadsheet', "'CADERNO TÉCNICO'", 'B2:T', [
        ['ETAPA', 3 => 'FORÇA', 18 => 'INSTRUMENTO FIPLAN'], ['I', 3 => 'PM', 18 => '1'],
    ]);
    FinancialSheetFixture::expectRead('fiplan-test-spreadsheet', "'FIPLAN'", 'C1:L', []);
    $this->getJson(STAGES_URI)->assertStatus(500)->assertJsonPath('status', 'error');
});
