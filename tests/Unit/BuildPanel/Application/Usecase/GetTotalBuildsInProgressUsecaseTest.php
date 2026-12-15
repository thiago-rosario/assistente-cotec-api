<?php

declare(strict_types=1);

use App\BuildPanel\Application\Usecase\GetTotalBuildsInProgressUsecase;
use App\BuildPanel\Domain\Repository\TechnicalNotebookRepositoryInterface;
use App\BuildPanel\Infra\Mapper\TechnicalNotebookSheetMapper;

it('counts each in-progress work after normalizing its status', function (): void {
    $repository = $this->createStub(TechnicalNotebookRepositoryInterface::class);
    $repository->method('buildInaugurationRecords')->willReturn([
        ['EM EXECUÇÃO'],
        ['STATUS DE OBRA'],
        ['EM EXECUÇÃO'],
        ['EM EXECUÇÃO'],
        ["\u{00A0} eM   ExEcUçÃo \t"],
    ]);
    $usecase = new GetTotalBuildsInProgressUsecase($repository, new TechnicalNotebookSheetMapper);

    $result = $usecase();

    expect($result->totalBuildsInProgress)->toBe(3);
});

it('excludes works with other statuses', function (?string $status): void {
    $repository = $this->createStub(TechnicalNotebookRepositoryInterface::class);
    $repository->method('buildInaugurationRecords')->willReturn([
        ['STATUS DE OBRA'],
        [$status],
    ]);
    $usecase = new GetTotalBuildsInProgressUsecase($repository, new TechnicalNotebookSheetMapper);

    $result = $usecase();

    expect($result->totalBuildsInProgress)->toBe(0);
})->with([
    'inaugurated' => ['INAUGURADA'],
    'completed' => ['CONCLUÍDA'],
    'delivered' => ['ENTREGUE'],
    'pending' => ['PENDÊNCIA'],
    'suppressed' => ['SUPRIMIDA'],
    'terminated contract' => ['CT. RESCINDIDO'],
    'empty status' => [''],
    'null status' => [null],
    'whitespace-only status' => [" \t\u{00A0}"],
    'unknown status' => ['PARALISADA'],
    'similar status' => ['EM EXECUÇÃO PARCIAL'],
]);
