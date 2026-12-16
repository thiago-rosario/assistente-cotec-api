<?php

declare(strict_types=1);

use Google\Service\Exception as GoogleServiceException;
use Revolution\Google\Sheets\Facades\Sheets;
use Tests\Feature\Financial\FinancialSheetFixture;

beforeEach(function (): void {
    FinancialSheetFixture::configure();
});

dataset('financial totals', [
    'paid' => ['invested_amount', 'C1:L', '12.11', '10.10', '2.01', '0.00', '12.11'],
    'current' => ['current_amount', 'C1:I', '15.20', '5.10', '3.10', '7.00', '8.20'],
    'balance' => ['amount_to_pay', 'C1:L', '3.09', '-5.00', '1.09', '7.00', '-3.91'],
]);

it('consolidates distinct instruments with the same force selection', function (
    string $field, string $range, string $all, string $pm, string $shared, string $joint, string $combined,
    string $query, array $forces, int $included, int $excluded
): void {
    FinancialSheetFixture::expectRead('notebook-test-spreadsheet', "'CADERNO TÉCNICO'", 'E2:T', [
        ['FORÇA', 15 => 'INSTRUMENTO FIPLAN'],
        [' pm ', 15 => '1'], ['PM', 15 => '1'],
        ['PC', 15 => '2'], ['PM', 15 => '2'],
        ['PC-PM', 15 => '3'],
    ]);
    FinancialSheetFixture::expectRead('fiplan-test-spreadsheet', "'FIPLAN'", $range, [
        ['NÚMERO DO INSTRUMENTO', 6 => 'VALOR ATUAL', 9 => 'VALORES ACUMULADOS PAGO'],
        ['1', 6 => '5,10', 9 => '10.10'],
        ['1', 6 => '5.10', 9 => '10,10'],
        ['2', 6 => '3.10', 9 => '2.01'],
        ['3', 6 => 7, 9 => 0],
    ]);

    $amount = match ($forces) {
        [] => $all,
        ['PM'] => $pm,
        ['PC-PM'] => $joint,
        ['PM', 'PC'] => $combined,
        default => '0.00',
    };
    $response = $this->getJson('/api/web/financial/total-'.str_replace('_', '-', $field).$query)
        ->assertOk()->assertJsonPath('status', 'success')
        ->assertJsonPath("data.total_{$field}", $amount)
        ->assertJsonPath('data.meta.applied_filters.force', $forces)
        ->assertJsonPath('data.meta.partial_coverage', false)
        ->assertJsonPath('data.meta.included_instruments', $included)
        ->assertJsonPath('data.meta.linked_instruments', $included + $excluded)
        ->assertJsonPath('data.meta.excluded_shared_instruments', $excluded)
        ->assertJsonPath("data.meta.excluded_shared_{$field}", $excluded ? $shared : '0.00');

    if ($field === 'amount_to_pay') {
        $response->assertJsonPath('data.meta.instruments_with_negative_balance', $forces === [] || in_array('PM', $forces, true) ? 1 : 0);
    }
    if ($forces === ['PM']) {
        $response->assertJsonPath("data.total_{$field}_formatted", match ($field) {
            'amount_to_pay' => '-R$ 5,00',
            'current_amount' => 'R$ 5,10',
            'invested_amount' => 'R$ 10,10',
        });
    }
})->with('financial totals')->with([
    ['', [], 3, 0],
    ['?force=%20pm', ['PM'], 1, 1],
    ['?force=pc%20-%20pm', ['PC-PM'], 1, 0],
    ['?force[]=pm&force[]=PC&force[]=PM', ['PM', 'PC'], 2, 0],
    ['?force=SSP', ['SSP'], 0, 0],
]);

it('rejects invalid force lists before reading the sheets', function (string $field): void {
    Sheets::shouldReceive('spreadsheet')->never();
    $this->getJson('/api/web/financial/total-'.str_replace('_', '-', $field).'?force[]=PM&force[]=X')
        ->assertUnprocessable()->assertJsonPath('status', 'fail');
})->with('financial totals');

it('reports notebook unavailability', function (string $field): void {
    FinancialSheetFixture::expectRead('notebook-test-spreadsheet', "'CADERNO TÉCNICO'", 'E2:T', new GoogleServiceException('Unavailable', 404));
    $this->getJson('/api/web/financial/total-'.str_replace('_', '-', $field))
        ->assertServiceUnavailable()->assertJsonPath('code', 2002);
})->with('financial totals');

it('reports financial read errors', function (string $field, string $range): void {
    FinancialSheetFixture::expectRead('notebook-test-spreadsheet', "'CADERNO TÉCNICO'", 'E2:T', [
        ['FORÇA', 15 => 'INSTRUMENTO FIPLAN'], ['PM', 15 => '1'],
    ]);
    FinancialSheetFixture::expectRead('fiplan-test-spreadsheet', "'FIPLAN'", $range, new RuntimeException('Unavailable'));
    $this->getJson('/api/web/financial/total-'.str_replace('_', '-', $field))
        ->assertInternalServerError()->assertJsonPath('code', 1002);
})->with('financial totals');

it('reports gaps in both columns without offsetting incomplete balances', function (): void {
    FinancialSheetFixture::expectRead('notebook-test-spreadsheet', "'CADERNO TÉCNICO'", 'E2:T', [
        ['FORÇA', 15 => 'INSTRUMENTO FIPLAN'],
        ['PM', 15 => '1'], ['PM', 15 => '2'], ['PM', 15 => '3'], ['PM', 15 => '4'],
    ]);
    FinancialSheetFixture::expectRead('fiplan-test-spreadsheet', "'FIPLAN'", 'C1:L', [
        ['NÚMERO DO INSTRUMENTO', 6 => 'VALOR ATUAL', 9 => 'VALORES ACUMULADOS PAGO'],
        ['1', 6 => '100.00'],
        ['2', 6 => 'invalid', 9 => '50.00'],
        ['3', 6 => 3, 9 => 1],
        ['3', 6 => 4, 9 => 2],
    ]);

    $this->getJson('/api/web/financial/total-amount-to-pay')->assertOk()
        ->assertJsonPath('data.total_amount_to_pay', '0.00')
        ->assertJsonPath('data.meta.partial_coverage', true)
        ->assertJsonPath('data.meta.included_instruments', 0)
        ->assertJsonPath('data.meta.missing_instruments', 1)
        ->assertJsonPath('data.meta.invalid_current_amounts', 1)
        ->assertJsonPath('data.meta.invalid_paid_amounts', 1)
        ->assertJsonPath('data.meta.conflicting_current_amounts', 1)
        ->assertJsonPath('data.meta.conflicting_paid_amounts', 1);
});
