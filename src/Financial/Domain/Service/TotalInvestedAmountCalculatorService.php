<?php

declare(strict_types=1);

namespace App\Financial\Domain\Service;

use App\Financial\Application\Interfaces\Service\TotalInvestedAmountCalculatorServiceInterface;
use App\Financial\Domain\ValueObject\InstrumentAmountTotal;
use App\Financial\Domain\ValueObject\InstrumentSelection;

final class TotalInvestedAmountCalculatorService implements TotalInvestedAmountCalculatorServiceInterface
{
    /** @param list<array{instrument:?string,paidAmount:mixed}> $financialInstruments */
    public function calculate(InstrumentSelection $selection, array $financialInstruments): InstrumentAmountTotal
    {
        return InstrumentAmountTotal::paid($selection, $financialInstruments);
    }
}
