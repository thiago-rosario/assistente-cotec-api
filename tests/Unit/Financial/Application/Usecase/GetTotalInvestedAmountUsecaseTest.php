<?php

declare(strict_types=1);

use App\BuildPanel\Domain\Repository\TechnicalNotebookRepositoryInterface;
use App\Financial\Application\DTO\ForceFilterInputDTO;
use App\Financial\Application\Usecase\GetTotalInvestedAmountUsecase;
use App\Financial\Domain\Repository\FinancialInstrumentRepositoryInterface;
use App\Financial\Domain\Service\TotalInvestedAmountCalculatorService;
use Psr\Log\LoggerInterface;

it('sums only the paid amounts of distinct linked instruments at cent precision', function (): void {
    $notebook = $this->createMock(TechnicalNotebookRepositoryInterface::class);
    $notebook->expects($this->once())->method('fiplanInstrumentsWithForces')->willReturn([
        ['force' => 'PM', 'instrument' => '90101.0001.21.0000001-1'],
        ['force' => 'PM', 'instrument' => "\u{00A0}90101.0001.21.0000001–1\t"],
        ['force' => 'PM', 'instrument' => '90101.0001.21.0000002-2'],
        ['force' => 'PM', 'instrument' => '90101.0001.21.0000003-3'],
        ['force' => 'PM', 'instrument' => null],
        ['force' => 'PM', 'instrument' => ''],
        ['force' => 'PM', 'instrument' => " \t\u{00A0}"],
    ]);
    $financialInstruments = $this->createMock(FinancialInstrumentRepositoryInterface::class);
    $financialInstruments->expects($this->once())->method('all')->willReturn([
        ['instrument' => '9010100012100000011', 'paidAmount' => 'R$ 123.456.789,10'],
        ['instrument' => '90101.0001.21.0000001-1', 'paidAmount' => '123456789.10'],
        ['instrument' => '90101.0001.21.0000002-2', 'paidAmount' => 0.20],
        ['instrument' => '90101.0001.21.0000003-3', 'paidAmount' => 0],
        ['instrument' => '90101.0001.21.0000004-4', 'paidAmount' => '1.000.000,00'],
        ['instrument' => '90101.0001.21.0000004-4', 'paidAmount' => 'invalid unlinked amount'],
        ['instrument' => null, 'paidAmount' => 100],
    ]);
    $logger = $this->createMock(LoggerInterface::class);
    $logger->expects($this->never())->method('warning');
    $usecase = new GetTotalInvestedAmountUsecase($notebook, $financialInstruments, new TotalInvestedAmountCalculatorService, $logger);

    $result = $usecase(new ForceFilterInputDTO([]));

    expect($result->totalInvestedAmount)->toBe('123456789.30')
        ->and($result->partialCoverage)->toBeFalse()
        ->and($result->linkedInstruments)->toBe(3)
        ->and($result->includedInstruments)->toBe(3)
        ->and($result->missingInstruments)->toBe(0)
        ->and($result->invalidPaidAmounts)->toBe(0)
        ->and($result->conflictingPaidAmounts)->toBe(0);
});

it('logs grouped inconsistencies and excludes the affected instruments from the verified amount', function (): void {
    $notebook = $this->createStub(TechnicalNotebookRepositoryInterface::class);
    $notebook->method('fiplanInstrumentsWithForces')->willReturn([
        ['force' => 'PM', 'instrument' => '90101.0001.21.0000001-1'],
        ['force' => 'PM', 'instrument' => '90101.0001.21.0000002-2'],
        ['force' => 'PM', 'instrument' => '90101.0001.21.0000003-3'],
        ['force' => 'PM', 'instrument' => '90101.0001.21.0000004-4'],
        ['force' => 'PM', 'instrument' => '90101.0001.21.0000005-5'],
    ]);
    $financialInstruments = $this->createStub(FinancialInstrumentRepositoryInterface::class);
    $financialInstruments->method('all')->willReturn([
        ['instrument' => '90101.0001.21.0000001-1', 'paidAmount' => '17,21'],
        ['instrument' => '90101.0001.21.0000003-3', 'paidAmount' => '15,00'],
        ['instrument' => '90101.0001.21.0000003-3', 'paidAmount' => '15,01'],
        ['instrument' => '90101.0001.21.0000003-3', 'paidAmount' => '15,00'],
        ['instrument' => '90101.0001.21.0000004-4', 'paidAmount' => '652,00'],
        ['instrument' => '90101.0001.21.0000004-4', 'paidAmount' => 'pending'],
        ['instrument' => '90101.0001.21.0000005-5', 'paidAmount' => '4,01'],
        ['instrument' => '90101.0001.21.0000005-5', 'paidAmount' => 'bad data'],
        ['instrument' => '90101.0001.21.0000005-5', 'paidAmount' => '4,02'],
    ]);
    $warnings = [];
    $logger = $this->createMock(LoggerInterface::class);
    $logger->expects($this->exactly(3))->method('warning')->willReturnCallback(
        static function (string $event, array $context) use (&$warnings): void {
            $instrumentNumbers = $context['instrument_numbers'];
            sort($instrumentNumbers, SORT_STRING);
            $warnings[$event] = $instrumentNumbers;
        },
    );
    $usecase = new GetTotalInvestedAmountUsecase($notebook, $financialInstruments, new TotalInvestedAmountCalculatorService, $logger);

    $result = $usecase(new ForceFilterInputDTO([]));

    expect($result->totalInvestedAmount)->toBe('17.21')
        ->and($result->partialCoverage)->toBeTrue()
        ->and($result->linkedInstruments)->toBe(5)
        ->and($result->includedInstruments)->toBe(1)
        ->and($result->missingInstruments)->toBe(1)
        ->and($result->invalidPaidAmounts)->toBe(2)
        ->and($result->conflictingPaidAmounts)->toBe(2)
        ->and($warnings)->toMatchArray([
            'financial_total_invested_amount_missing_instruments' => ['9010100012100000022'],
            'financial_total_invested_amount_invalid_paid_amounts' => ['9010100012100000044', '9010100012100000055'],
            'financial_total_invested_amount_conflicting_paid_amounts' => ['9010100012100000033', '9010100012100000055'],
        ]);
});

it('does not treat an invalid paid value as a verified zero', function (mixed $paidAmount): void {
    $notebook = $this->createStub(TechnicalNotebookRepositoryInterface::class);
    $notebook->method('fiplanInstrumentsWithForces')->willReturn([['force' => 'PM', 'instrument' => '90101.0001.21.0000001-1']]);
    $financialInstruments = $this->createStub(FinancialInstrumentRepositoryInterface::class);
    $financialInstruments->method('all')->willReturn([
        ['instrument' => '90101.0001.21.0000001-1', 'paidAmount' => $paidAmount],
    ]);
    $logger = $this->createStub(LoggerInterface::class);
    $usecase = new GetTotalInvestedAmountUsecase($notebook, $financialInstruments, new TotalInvestedAmountCalculatorService, $logger);

    $result = $usecase(new ForceFilterInputDTO([]));

    expect($result->totalInvestedAmount)->toBe('0.00')
        ->and($result->includedInstruments)->toBe(0)
        ->and($result->missingInstruments)->toBe(0)
        ->and($result->invalidPaidAmounts)->toBe(1);
})->with([
    'missing value' => [null],
    'blank value' => [''],
    'boolean value' => [false],
    'formula error' => ['#VALUE!'],
    'fraction smaller than a cent' => ['12,3456'],
    'invalid grouping' => ['1.23.456,70'],
]);

it('sums decimal strings and typed values beyond the integer range in cents', function (): void {
    $notebook = $this->createStub(TechnicalNotebookRepositoryInterface::class);
    $notebook->method('fiplanInstrumentsWithForces')->willReturn([
        ['force' => 'PM', 'instrument' => '90101.0001.21.0000001-1'],
        ['force' => 'PM', 'instrument' => '90101.0001.21.0000002-2'],
        ['force' => 'PM', 'instrument' => '90101.0001.21.0000003-3'],
    ]);
    $financialInstruments = $this->createStub(FinancialInstrumentRepositoryInterface::class);
    $financialInstruments->method('all')->willReturn([
        ['instrument' => '90101.0001.21.0000001-1', 'paidAmount' => '92,233,720,368,547,758.07'],
        ['instrument' => '90101.0001.21.0000002-2', 'paidAmount' => 0.02],
        ['instrument' => '90101.0001.21.0000003-3', 'paidAmount' => 1],
    ]);
    $logger = $this->createMock(LoggerInterface::class);
    $logger->expects($this->never())->method('warning');
    $usecase = new GetTotalInvestedAmountUsecase($notebook, $financialInstruments, new TotalInvestedAmountCalculatorService, $logger);

    $result = $usecase(new ForceFilterInputDTO([]));

    expect($result->totalInvestedAmount)->toBe('92233720368547759.09')
        ->and($result->partialCoverage)->toBeFalse();
});
