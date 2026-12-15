<?php

declare(strict_types=1);

use App\BuildPanel\Application\Exception\BuildInaugurationColumnsNotFoundException;
use App\BuildPanel\Application\Exception\TechnicalNotebookUnavailableException;
use App\BuildPanel\Application\Interfaces\Mapper\TechnicalNotebookSheetMapperInterface;
use App\BuildPanel\Application\Usecase\GetTotalBuildsReadyForInaugurationUsecase;
use App\BuildPanel\Domain\Repository\TechnicalNotebookRepositoryInterface;
use App\BuildPanel\Infra\Mapper\TechnicalNotebookSheetMapper;

it('counts only completed works with an absent inauguration date', function (
    ?string $status,
    mixed $date,
    int $expectedTotal,
): void {
    $repository = $this->createStub(TechnicalNotebookRepositoryInterface::class);
    $repository->method('buildInaugurationRecords')->willReturn([
        ['STATUS DE OBRA', 'DATA DE INAUGURAÇÃO'],
        [$status, $date],
    ]);
    $usecase = new GetTotalBuildsReadyForInaugurationUsecase($repository, new TechnicalNotebookSheetMapper);

    $result = $usecase();

    expect($result->totalBuildsReadyForInauguration)->toBe($expectedTotal);
})->with([
    'completed without a date' => ['CONCLUÍDA', null, 1],
    'completed with a whitespace-only date' => ['concluída', " \t\u{00A0}", 1],
    'completed with a date' => ['CONCLUÍDA', '15/12/2026', 0],
    'completed with a serial date' => ['CONCLUÍDA', 46371, 0],
    'completed with a not applicable date' => ['CONCLUÍDA', 'Não se aplica', 0],
    'completed with an unrecognized date' => ['CONCLUÍDA', 'a definir', 0],
    'completed with a boolean value in the date field' => ['CONCLUÍDA', false, 0],
    'completed with zero in the date field' => ['CONCLUÍDA', 0, 0],
    'delivered without a date' => ['ENTREGUE', null, 0],
    'inaugurated without a date' => ['INAUGURADA', null, 0],
    'in progress without a date' => ['EM EXECUÇÃO', null, 0],
    'another status without a date' => ['PARALISADA', null, 0],
    'similar status without a date' => ['OBRA CONCLUÍDA', null, 0],
    'missing status and date' => [null, null, 0],
]);

it('counts each eligible row after the header, including repeated rows', function (): void {
    $repository = $this->createStub(TechnicalNotebookRepositoryInterface::class);
    $repository->method('buildInaugurationRecords')->willReturn([
        4 => ['CONCLUÍDA', null],
        [' status   de obra ', 'data inauguração'],
        [' concluída ', ' '],
        'invalid row',
        [],
        ['STATUS DE OBRA', 'DATA DE INAUGURAÇÃO'],
        ['CONCLUÍDA'],
        ['CONCLUÍDA'],
        ['ENTREGUE', 'Não se aplica'],
    ]);
    $usecase = new GetTotalBuildsReadyForInaugurationUsecase($repository, new TechnicalNotebookSheetMapper);

    $result = $usecase();

    expect($result->totalBuildsReadyForInauguration)->toBe(3);
});

it('skips repeated headers and returns zero when there are no data rows', function (): void {
    $repository = $this->createStub(TechnicalNotebookRepositoryInterface::class);
    $repository->method('buildInaugurationRecords')->willReturn([
        ['STATUS DE OBRA', 'DATA DE INAUGURAÇÃO'],
        [' status   de obra ', 'DATA INAUGURACAO'],
    ]);
    $mapper = $this->getMockBuilder(TechnicalNotebookSheetMapper::class)
        ->onlyMethods(['fromBuildInaugurationCells'])
        ->getMock();
    $mapper->expects($this->never())->method('fromBuildInaugurationCells');
    $usecase = new GetTotalBuildsReadyForInaugurationUsecase($repository, $mapper);

    $result = $usecase();

    expect($result->totalBuildsReadyForInauguration)->toBe(0);
});

it('signals when the inauguration data has no complete header', function (): void {
    $repository = $this->createStub(TechnicalNotebookRepositoryInterface::class);
    $repository->method('buildInaugurationRecords')->willReturn([
        ['STATUS DE OBRA', 'OUTRO CABEÇALHO'],
        ['CONCLUÍDA', null],
    ]);
    $usecase = new GetTotalBuildsReadyForInaugurationUsecase($repository, new TechnicalNotebookSheetMapper);

    expect(fn () => $usecase())->toThrow(BuildInaugurationColumnsNotFoundException::class);
});

it('propagates a repository failure without mapping rows', function (): void {
    $failure = new TechnicalNotebookUnavailableException;
    $repository = $this->createStub(TechnicalNotebookRepositoryInterface::class);
    $repository->method('buildInaugurationRecords')->willThrowException($failure);
    $mapper = $this->createMock(TechnicalNotebookSheetMapperInterface::class);
    $mapper->expects($this->never())->method('fromBuildInaugurationRows');
    $usecase = new GetTotalBuildsReadyForInaugurationUsecase($repository, $mapper);

    expect(fn () => $usecase())->toThrow($failure);
});
