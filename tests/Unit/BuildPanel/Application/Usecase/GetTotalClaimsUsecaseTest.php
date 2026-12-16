<?php

declare(strict_types=1);

use App\BuildPanel\Application\Usecase\GetTotalClaimsUsecase;
use App\BuildPanel\Domain\Repository\TechnicalNotebookRepositoryInterface;
use Psr\Log\LoggerInterface;

afterEach(function (): void {
    Mockery::close();
});

it('counts each eligible claim stage once per record', function (array $stages, int $expectedTotal): void {
    $repository = Mockery::mock(TechnicalNotebookRepositoryInterface::class);
    $repository->shouldReceive('claimStages')->once()->andReturn($stages);
    $logger = Mockery::mock(LoggerInterface::class);
    $logger->shouldNotReceive('warning');
    $usecase = new GetTotalClaimsUsecase($repository, $logger);

    $result = $usecase->__invoke();

    expect($result->totalClaims)->toBe($expectedTotal);
})->with([
    'claim' => [['PLEITO'], 1],
    'proinfra claim' => [['PLEITO-PROINFRA'], 1],
    'tendered' => [['LICITADO'], 0],
    'in tender' => [['EM LICITAÇÃO'], 0],
    'null stage' => [[null], 0],
    'empty stage' => [[''], 0],
    'empty source' => [[], 0],
    'separate records with equal stages' => [['PLEITO', 'PLEITO'], 2],
]);

it('logs an unknown stage and continues counting other records', function (string $stage): void {
    $repository = Mockery::mock(TechnicalNotebookRepositoryInterface::class);
    $repository->shouldReceive('claimStages')->once()->andReturn(['PLEITO', $stage, 'PLEITO-PROINFRA']);
    $logger = Mockery::mock(LoggerInterface::class);
    $logger->shouldReceive('warning')->once()->with('build_panel_overview_unknown_claim_stage', ['stage' => $stage]);
    $usecase = new GetTotalClaimsUsecase($repository, $logger);

    $result = $usecase->__invoke();

    expect($result->totalClaims)->toBe(2);
})->with([
    'unknown stage' => 'EM ANÁLISE',
    'partial claim stage' => 'PLEITO-PROINFRA EXTRA',
]);
