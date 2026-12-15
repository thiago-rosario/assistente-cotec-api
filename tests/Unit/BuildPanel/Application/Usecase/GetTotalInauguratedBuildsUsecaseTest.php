<?php

declare(strict_types=1);

use App\BuildPanel\Application\Exception\BuildInaugurationColumnsNotFoundException;
use App\BuildPanel\Application\Exception\TechnicalNotebookUnavailableException;
use App\BuildPanel\Application\Usecase\GetTotalInauguratedBuildsUsecase;
use App\BuildPanel\Domain\Repository\TechnicalNotebookRepositoryInterface;
use App\BuildPanel\Infra\Mapper\TechnicalNotebookSheetMapper;
use App\Core\Exception\GoogleSheetReadException;

it('counts a work only when the normalized status is inaugurated', function (array $row, int $expectedTotal): void {
    $repository = $this->createStub(TechnicalNotebookRepositoryInterface::class);
    $repository->method('buildInaugurationRecords')->willReturn([
        ['STATUS DE OBRA', 'DATA DE INAUGURAÇÃO'],
        $row,
    ]);
    $usecase = new GetTotalInauguratedBuildsUsecase($repository, new TechnicalNotebookSheetMapper);

    $result = $usecase();

    expect($result->totalInauguratedBuilds)->toBe($expectedTotal);
})->with([
    'inaugurated with a date' => [['INAUGURADA', '15/12/2026'], 1],
    'inaugurated with a serial date' => [['INAUGURADA', 46371], 1],
    'inaugurated with a null date' => [['INAUGURADA', null], 1],
    'inaugurated with an empty date' => [['INAUGURADA', ''], 1],
    'inaugurated with an omitted date cell' => [['INAUGURADA'], 1],
    'mixed case with surrounding Unicode whitespace' => [["\u{00A0} iNaUgUrAdA \t", null], 1],
    'in progress' => [['EM EXECUÇÃO', null], 0],
    'delivered with a date' => [['ENTREGUE', '15/12/2026'], 0],
    'completed with a serial date' => [['CONCLUÍDA', 46371], 0],
    'suppressed' => [['SUPRIMIDA', null], 0],
    'pending' => [['PENDÊNCIA', null], 0],
    'terminated contract' => [['CT. RESCINDIDO', null], 0],
    'unknown status' => [['PARALISADA', null], 0],
    'similar status' => [['OBRA INAUGURADA', '15/12/2026'], 0],
    'empty status with a date' => [['', '15/12/2026'], 0],
    'null status with a date' => [[null, '15/12/2026'], 0],
    'whitespace-only status' => [[" \t\u{00A0}", null], 0],
    'boolean status' => [[false, null], 0],
    'numeric status' => [[0, null], 0],
]);

it('counts repeated records individually after the status header', function (): void {
    $repository = $this->createStub(TechnicalNotebookRepositoryInterface::class);
    $repository->method('buildInaugurationRecords')->willReturn([
        ['INAUGURADA'],
        [' status   de obra '],
        ['INAUGURADA'],
        [],
        ['STATUS DE OBRA'],
        ['INAUGURADA'],
    ]);
    $usecase = new GetTotalInauguratedBuildsUsecase($repository, new TechnicalNotebookSheetMapper);

    $result = $usecase();

    expect($result->totalInauguratedBuilds)->toBe(2);
});

it('returns zero when the status header has no records', function (): void {
    $repository = $this->createStub(TechnicalNotebookRepositoryInterface::class);
    $repository->method('buildInaugurationRecords')->willReturn([['STATUS DE OBRA']]);
    $usecase = new GetTotalInauguratedBuildsUsecase($repository, new TechnicalNotebookSheetMapper);

    $result = $usecase();

    expect($result->totalInauguratedBuilds)->toBe(0);
});

it('signals a source structure error when the status header is missing', function (): void {
    $repository = $this->createStub(TechnicalNotebookRepositoryInterface::class);
    $repository->method('buildInaugurationRecords')->willReturn([
        [null, 'DATA DE INAUGURAÇÃO'],
        ['INAUGURADA'],
    ]);
    $usecase = new GetTotalInauguratedBuildsUsecase($repository, new TechnicalNotebookSheetMapper);

    expect(fn () => $usecase())->toThrow(BuildInaugurationColumnsNotFoundException::class);
});

it('propagates a failure from the technical notebook repository', function (string $exceptionClass): void {
    $failure = new $exceptionClass;
    $repository = $this->createStub(TechnicalNotebookRepositoryInterface::class);
    $repository->method('buildInaugurationRecords')->willThrowException($failure);
    $usecase = new GetTotalInauguratedBuildsUsecase($repository, new TechnicalNotebookSheetMapper);

    expect(fn () => $usecase())->toThrow($failure);
})->with([
    'source unavailable' => TechnicalNotebookUnavailableException::class,
    'read failure' => GoogleSheetReadException::class,
]);
