<?php

declare(strict_types=1);

use App\BuildPanel\Domain\Repository\ForceDistributionRepositoryInterface;
use App\BuildPanel\Domain\Repository\TechnicalNotebookRepositoryInterface;
use App\BuildPanel\Infra\Repository\ForceDistributionGoogleSheetRepository;
use Google\Service\Exception as GoogleServiceException;
use Illuminate\Support\Facades\Log;
use Psr\Log\LoggerInterface;
use Tests\Feature\Financial\FinancialSheetFixture;

const FORCE_DISTRIBUTION_URI = '/api/web/build-panel/indicators/force-distribution';

beforeEach(function (): void {
    FinancialSheetFixture::configure();
});

function expectDistributionNotebook(array|Throwable $rows): void
{
    $header = ['FORÇA', 4 => 'VALOR ESTIMADO', 12 => 'ETAPA PLEITO', 15 => 'INSTRUMENTO FIPLAN'];
    FinancialSheetFixture::expectRead('notebook-test-spreadsheet', "'CADERNO TÉCNICO'", 'E2:T', is_array($rows) ? [$header, ...$rows] : $rows);
}

function expectDistributionPayments(array|Throwable $rows): void
{
    $header = ['NÚMERO DO INSTRUMENTO', 9 => 'VALORES ACUMULADOS PAGO'];
    FinancialSheetFixture::expectRead('fiplan-test-spreadsheet', "'FIPLAN'", 'C1:L', is_array($rows) ? [$header, ...$rows] : $rows);
}

it('resolves force distribution separately from the technical notebook', function (): void {
    expect(app(ForceDistributionRepositoryInterface::class))->toBeInstanceOf(ForceDistributionGoogleSheetRepository::class)
        ->and(app(TechnicalNotebookRepositoryInterface::class))->not->toBeInstanceOf(ForceDistributionRepositoryInterface::class);
});

it('resolves the endpoint and consolidates independent claims and exclusive historical payments', function (): void {
    Log::spy();
    app()->instance(LoggerInterface::class, Log::getFacadeRoot());
    expectDistributionNotebook([
        [' pc - pm ', 4 => '0,10', 12 => ' pleito ', 15 => '00.1-2'],
        ['PC-PM', 4 => '0.20', 12 => 'pleito-proinfra', 15 => '0012'],
        ['PC-PM', 12 => 'PLEITO', 15 => '99'],
        ['PM', 4 => '999', 12 => 'LICITADO', 15 => '99'],
        ['PM', 4 => 'erro', 12 => 'PLEITO'],
        ['PC', 4 => '999', 12 => 'EM LICITAÇÃO', 15 => '12'],
        ['PC', 12 => 'RESCINDIDO', 15 => '13'],
        ['PC', 12 => 'SUPRIMIDA', 15 => '14'],
        ['PC', 15 => '15'],
        ['CBM', 4 => 0, 12 => 'PLEITO', 15 => '16'],
        ['DPT', 12 => 'PLEITO', 15 => '17'],
        ['DPT', 15 => '18'],
        ['XX', 4 => 500, 12 => 'PLEITO', 15 => '18'],
    ]);
    expectDistributionPayments([
        ['0012', 9 => '10,10'], ['0012', 9 => '10.10'], ['99', 9 => 999],
        ['12', 9 => '0.10'], ['13', 9 => '0.20'], ['14', 9 => '0.01'],
        ['15', 9 => 1], ['15', 9 => 2], ['16', 8 => 200, 9 => 0],
        ['17', 9 => 'x'], ['18', 9 => 300],
    ]);

    $this->getJson(FORCE_DISTRIBUTION_URI)->assertOk()->assertExactJson([
        'status' => 'success', 'data' => ['forces' => [
            ['force' => 'PC-PM', 'total_claims' => 3, 'estimated_amount' => '0.30', 'invested_amount' => '10.10'],
            ['force' => 'PM', 'total_claims' => 1, 'estimated_amount' => null, 'invested_amount' => null],
            ['force' => 'PC', 'total_claims' => 0, 'estimated_amount' => '0.00', 'invested_amount' => '0.31'],
            ['force' => 'CBM', 'total_claims' => 1, 'estimated_amount' => '0.00', 'invested_amount' => '0.00'],
            ['force' => 'DPT', 'total_claims' => 1, 'estimated_amount' => null, 'invested_amount' => null],
            ['force' => 'SSP', 'total_claims' => 0, 'estimated_amount' => '0.00', 'invested_amount' => '0.00'],
        ]],
    ]);
    foreach (['unknown_force', 'invalid_estimate', 'shared_instrument', 'invalid_payment', 'conflicting_payment'] as $warning) {
        Log::shouldHaveReceived('warning')->with('build_panel_distribution_'.$warning, Mockery::type('array'))->atLeast()->once();
    }
});

it('matches the overview count and preserves repeated claims with missing instruments', function (): void {
    $stages = ['PLEITO', 'PLEITO', ' pleito-proinfra ', 'EM LICITAÇÃO', 'LICITADO'];
    expectDistributionNotebook(array_map(fn (string $stage): array => ['PM', 4 => '1,01', 12 => $stage, 15 => '007'], $stages));
    expectDistributionPayments([]);
    FinancialSheetFixture::expectRead('notebook-test-spreadsheet', "'CADERNO TÉCNICO'", 'Q2:Q', [['ETAPA PLEITO'], ...array_chunk($stages, 1)]);

    $forces = $this->getJson(FORCE_DISTRIBUTION_URI)->assertOk()->assertJsonPath('data.forces.1.invested_amount', null)
        ->assertJsonPath('data.forces.1.estimated_amount', '3.03')->json('data.forces');
    $this->getJson('/api/web/build-panel/overview/claims')->assertOk()->assertJsonPath('data.totalClaims', array_sum(array_column($forces, 'total_claims')));
});

it('returns six zero balances for valid empty sheets', function (): void {
    expectDistributionNotebook([]);
    expectDistributionPayments([]);
    $forces = $this->getJson(FORCE_DISTRIBUTION_URI)->assertOk()->json('data.forces');
    expect(array_column($forces, 'force'))->toBe(['PC-PM', 'PM', 'PC', 'CBM', 'DPT', 'SSP']);
    foreach ($forces as $force) {
        expect($force)->toMatchArray(['total_claims' => 0, 'estimated_amount' => '0.00', 'invested_amount' => '0.00']);
    }
});

it('reports distribution source failures', function (bool $notebook, int $status): void {
    $failure = new GoogleServiceException('Unavailable', 404);
    expectDistributionNotebook($notebook ? $failure : []);
    if (! $notebook) {
        expectDistributionPayments($failure);
    }
    $this->getJson(FORCE_DISTRIBUTION_URI)->assertStatus($status)->assertJsonPath('status', 'error');
})->with([[true, 503], [false, 500]]);
