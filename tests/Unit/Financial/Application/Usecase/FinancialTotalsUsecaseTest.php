<?php

declare(strict_types=1);

use App\BuildPanel\Domain\Enum\ForceEnum;
use App\BuildPanel\Domain\Repository\TechnicalNotebookRepositoryInterface;
use App\Financial\Application\DTO\ForceFilterInputDTO;
use App\Financial\Application\DTO\GetTotalInitialAmountInputDTO;
use App\Financial\Application\Usecase\GetTotalAddendumAmountUsecase;
use App\Financial\Application\Usecase\GetTotalAmountToPayUsecase;
use App\Financial\Application\Usecase\GetTotalCurrentAmountUsecase;
use App\Financial\Application\Usecase\GetTotalInitialAmountUsecase;
use App\Financial\Application\Usecase\GetTotalInvestedAmountUsecase;
use App\Financial\Domain\Repository\FinancialInstrumentRepositoryInterface;
use App\Financial\Domain\Service\TotalInitialAmountCalculatorService;
use App\Financial\Domain\Service\TotalInvestedAmountCalculatorService;
use App\Financial\Domain\ValueObject\MonetaryAmountValueObject;
use Psr\Log\NullLogger;

it('requires both verified amounts for each balance and only the relevant column for other totals', function (): void {
    $notebook = $this->createStub(TechnicalNotebookRepositoryInterface::class);
    $notebook->method('fiplanInstrumentsWithForces')->willReturn(array_map(
        static fn (int $id): array => ['instrument' => (string) $id, 'force' => 'PM'], range(1, 6)
    ));
    $records = [
        ['instrument' => '1', 'currentAmount' => '92233720368547758.01', 'paidAmount' => '92233720368547758.03'],
        ['instrument' => '2', 'currentAmount' => null, 'paidAmount' => 3],
        ['instrument' => '3', 'currentAmount' => 4, 'paidAmount' => 'bad'],
        ['instrument' => '4', 'currentAmount' => 5, 'paidAmount' => 6],
        ['instrument' => '4', 'currentAmount' => 7, 'paidAmount' => 6],
        ['instrument' => '5', 'currentAmount' => 8, 'paidAmount' => 9],
        ['instrument' => '5', 'currentAmount' => 8, 'paidAmount' => 10],
    ];
    $financial = $this->createStub(FinancialInstrumentRepositoryInterface::class);
    foreach (['all', 'currentAmounts', 'currentAndPaidAmounts'] as $method) {
        $financial->method($method)->willReturn($records);
    }
    $logger = new NullLogger;
    $input = new ForceFilterInputDTO([ForceEnum::Pm]);

    $paid = (new GetTotalInvestedAmountUsecase($notebook, $financial, new TotalInvestedAmountCalculatorService, $logger))($input);
    $current = (new GetTotalCurrentAmountUsecase($notebook, $financial, $logger))($input);
    $balance = (new GetTotalAmountToPayUsecase($notebook, $financial, $logger))($input);

    expect($paid->totalInvestedAmount)->toBe('92233720368547767.03')
        ->and($current->totalCurrentAmount)->toBe('92233720368547770.01')
        ->and($balance->totalAmountToPay)->toBe('-0.02')
        ->and($balance->instrumentsWithNegativeBalance)->toBe(1)
        ->and($balance->includedInstruments)->toBe(1);
    foreach ([$paid, $current, $balance] as $result) {
        expect($result->partialCoverage)->toBeTrue()->and($result->missingInstruments)->toBe(1);
    }
    foreach ([$paid, $balance] as $result) {
        expect($result->invalidPaidAmounts)->toBe(1)->and($result->conflictingPaidAmounts)->toBe(1);
    }
    foreach ([$current, $balance] as $result) {
        expect($result->invalidCurrentAmounts)->toBe(1)->and($result->conflictingCurrentAmounts)->toBe(1);
    }
});

it('reconciles all five indicators for identical valid coverage', function (): void {
    $notebook = $this->createStub(TechnicalNotebookRepositoryInterface::class);
    $notebook->method('fiplanInstrumentsWithForces')->willReturn([
        ['instrument' => '1', 'force' => 'PM'], ['instrument' => '2', 'force' => 'PM'], ['instrument' => '2', 'force' => 'PC'],
    ]);
    $financial = $this->createStub(FinancialInstrumentRepositoryInterface::class);
    foreach (['all', 'initialAmounts', 'initialAndCurrentAmounts', 'currentAmounts', 'currentAndPaidAmounts'] as $method) {
        $financial->method($method)->willReturn([
            ['instrument' => '1', 'initialAmount' => '10.01', 'currentAmount' => '9.99', 'paidAmount' => '2.31'],
            ['instrument' => '2', 'initialAmount' => 1, 'currentAmount' => 2, 'paidAmount' => 3],
        ]);
    }
    $logger = new NullLogger;
    $input = new ForceFilterInputDTO([ForceEnum::Pm]);
    $initialInput = new GetTotalInitialAmountInputDTO($input->forces);

    $initial = (new GetTotalInitialAmountUsecase($notebook, $financial, new TotalInitialAmountCalculatorService, $logger))($initialInput);
    $change = (new GetTotalAddendumAmountUsecase($notebook, $financial, $logger))($initialInput);
    $paid = (new GetTotalInvestedAmountUsecase($notebook, $financial, new TotalInvestedAmountCalculatorService, $logger))($input);
    $current = (new GetTotalCurrentAmountUsecase($notebook, $financial, $logger))($input);
    $balance = (new GetTotalAmountToPayUsecase($notebook, $financial, $logger))($input);

    expect($current->totalCurrentAmount)->toBe('9.99')
        ->and(MonetaryAmountValueObject::from($initial->totalInitialAmount)->plus(MonetaryAmountValueObject::from($change->totalAddendumAmount))->toDecimal())->toBe($current->totalCurrentAmount)
        ->and(MonetaryAmountValueObject::from($paid->totalInvestedAmount)->plus(MonetaryAmountValueObject::from($balance->totalAmountToPay))->toDecimal())->toBe($current->totalCurrentAmount)
        ->and($balance->excludedSharedAmountToPay)->toBe('-1.00')
        ->and($balance->instrumentsWithNegativeBalance)->toBe(0);
});
