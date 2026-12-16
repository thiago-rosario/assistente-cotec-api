<?php

declare(strict_types=1);

namespace App\Financial\Domain\Service;

use App\Financial\Application\Interfaces\Service\TotalInvestedAmountCalculatorServiceInterface;
use App\Financial\Domain\ValueObject\InstrumentAmountTotalValueObject;
use App\Financial\Domain\ValueObject\InstrumentSelectionValueObject;

final class TotalInvestedAmountCalculatorService implements TotalInvestedAmountCalculatorServiceInterface
{
    /** @param list<array{instrument:?string,paidAmount:mixed}> $financialInstruments */
    public function calculate(InstrumentSelectionValueObject $selection, array $financialInstruments): InstrumentAmountTotalValueObject
    {
        return InstrumentAmountTotalValueObject::paid($selection, $financialInstruments);
    }
}
