<?php

declare(strict_types=1);

use App\BuildPanel\Domain\Enum\ForceEnum;
use App\BuildPanel\Domain\Repository\TechnicalNotebookRepositoryInterface;
use App\Financial\Application\DTO\GetTotalInitialAmountInputDTO;
use App\Financial\Application\Usecase\GetTotalAddendumAmountUsecase;
use App\Financial\Domain\Repository\FinancialInstrumentRepositoryInterface;
use Psr\Log\LoggerInterface;

it('excludes ambiguous pairs and sums only known shared variations within scope', function (): void {
    $notebook = $this->createMock(TechnicalNotebookRepositoryInterface::class);
    $notebook->expects($this->once())->method('fiplanInstrumentsWithForces')->willReturn([
        ...array_map(static fn (int $id): array => ['instrument' => (string) $id, 'force' => 'PM'], range(1, 8)),
        ['instrument' => '7', 'force' => null],
        ['instrument' => '8', 'force' => 'PC'],
        ['instrument' => '9', 'force' => 'SSP'],
    ]);
    $financial = $this->createMock(FinancialInstrumentRepositoryInterface::class);
    $financial->expects($this->once())->method('initialAndCurrentAmounts')->willReturn([
        ['instrument' => '1', 'initialAmount' => '9007199254740992.01', 'currentAmount' => '9007199254740992.10'],
        ['instrument' => '2', 'initialAmount' => null, 'currentAmount' => 5],
        ['instrument' => '3', 'initialAmount' => 4, 'currentAmount' => 'invalid'],
        ['instrument' => '3', 'initialAmount' => 4, 'currentAmount' => 6],
        ['instrument' => '4', 'initialAmount' => 5, 'currentAmount' => 6],
        ['instrument' => '4', 'initialAmount' => 6, 'currentAmount' => 6],
        ['instrument' => '5', 'initialAmount' => 6, 'currentAmount' => 3],
        ['instrument' => '5', 'initialAmount' => 6, 'currentAmount' => 4],
        ['instrument' => '7', 'initialAmount' => 10, 'currentAmount' => '12,34'],
        ['instrument' => '8', 'initialAmount' => 12, 'currentAmount' => null],
    ]);
    $logger = $this->createMock(LoggerInterface::class);
    $logger->expects($this->exactly(6))->method('warning');
    $usecase = new GetTotalAddendumAmountUsecase($notebook, $financial, $logger);
    $result = $usecase(new GetTotalInitialAmountInputDTO([ForceEnum::Pm]));

    expect($result->totalAddendumAmount)->toBe('0.09')
        ->and($result->partialCoverage)->toBeTrue()
        ->and($result->linkedInstruments)->toBe(8)
        ->and($result->includedInstruments)->toBe(1)
        ->and($result->missingInstruments)->toBe(1)
        ->and($result->invalidInitialAmounts)->toBe(1)
        ->and($result->invalidCurrentAmounts)->toBe(2)
        ->and($result->conflictingInitialAmounts)->toBe(1)
        ->and($result->conflictingCurrentAmounts)->toBe(1)
        ->and($result->excludedSharedInstruments)->toBe(2)
        ->and($result->excludedSharedAddendumAmount)->toBe('2.34');
});

it('keeps both signed subtotals when changes cancel exactly', function (): void {
    $notebook = $this->createStub(TechnicalNotebookRepositoryInterface::class);
    $notebook->method('fiplanInstrumentsWithForces')->willReturn([
        ['instrument' => '1', 'force' => 'PM'],
        ['instrument' => '2', 'force' => 'PC'],
    ]);
    $financial = $this->createStub(FinancialInstrumentRepositoryInterface::class);
    $financial->method('initialAndCurrentAmounts')->willReturn([
        ['instrument' => '1', 'initialAmount' => '0.10', 'currentAmount' => '0.30'],
        ['instrument' => '2', 'initialAmount' => '0.20', 'currentAmount' => 0],
    ]);

    $usecase = new GetTotalAddendumAmountUsecase($notebook, $financial, $this->createStub(LoggerInterface::class));
    $result = $usecase(new GetTotalInitialAmountInputDTO([]));

    expect($result->totalAddendumAmount)->toBe('0.00')
        ->and($result->totalPositiveVariation)->toBe('0.20')
        ->and($result->totalNegativeVariation)->toBe('-0.20')
        ->and($result->instrumentsWithoutVariation)->toBe(0)
        ->and($result->includedInstruments)->toBe(2)
        ->and($result->partialCoverage)->toBeFalse();
});
