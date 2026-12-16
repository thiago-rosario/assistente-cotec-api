<?php

declare(strict_types=1);

use App\BuildPanel\Domain\Enum\ForceEnum;
use App\BuildPanel\Domain\Repository\TechnicalNotebookRepositoryInterface;
use App\Financial\Application\DTO\GetTotalInitialAmountInputDTO;
use App\Financial\Application\Usecase\GetTotalInitialAmountUsecase;
use App\Financial\Domain\Repository\FinancialInstrumentRepositoryInterface;
use App\Financial\Domain\Service\TotalInitialAmountCalculatorService;
use Psr\Log\LoggerInterface;

it('logs coverage gaps without assigning uncertain or conflicting values', function (): void {
    $notebook = $this->createMock(TechnicalNotebookRepositoryInterface::class);
    $notebook->expects($this->once())->method('fiplanInstrumentsWithForces')->willReturn([
        ...array_map(static fn (int $id): array => ['instrument' => (string) $id, 'force' => 'PM'], range(1, 7)),
        ['instrument' => '7', 'force' => null],
        ['instrument' => '8', 'force' => 'PC'],
    ]);
    $financial = $this->createMock(FinancialInstrumentRepositoryInterface::class);
    $financial->expects($this->once())->method('initialAmounts')->willReturn([
        ['instrument' => '1', 'initialAmount' => '9007199254740992.01'],
        ['instrument' => '2', 'initialAmount' => '0,09'],
        ['instrument' => '3', 'initialAmount' => null],
        ['instrument' => '4', 'initialAmount' => 'invalid'],
        ['instrument' => '4', 'initialAmount' => 100],
        ['instrument' => '5', 'initialAmount' => 10],
        ['instrument' => '5', 'initialAmount' => 11],
        ['instrument' => '7', 'initialAmount' => '12,34'],
    ]);
    $logger = $this->createMock(LoggerInterface::class);
    $logger->expects($this->exactly(4))->method('warning');
    $usecase = new GetTotalInitialAmountUsecase($notebook, $financial, new TotalInitialAmountCalculatorService, $logger);
    $result = $usecase(new GetTotalInitialAmountInputDTO([ForceEnum::Pm]));

    expect($result->totalInitialAmount)->toBe('9007199254740992.10')
        ->and($result->partialCoverage)->toBeTrue()
        ->and($result->linkedInstruments)->toBe(7)
        ->and($result->includedInstruments)->toBe(2)
        ->and($result->missingInstruments)->toBe(1)
        ->and($result->invalidInitialAmounts)->toBe(2)
        ->and($result->conflictingInitialAmounts)->toBe(1)
        ->and($result->excludedSharedInstruments)->toBe(1)
        ->and($result->excludedSharedInitialAmount)->toBe('12.34');
});
