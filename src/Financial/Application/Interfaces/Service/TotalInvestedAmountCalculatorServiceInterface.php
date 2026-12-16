<?php

declare(strict_types=1);

namespace App\Financial\Application\Interfaces\Service;

use App\Financial\Domain\ValueObject\InstrumentAmountTotalValueObject;
use App\Financial\Domain\ValueObject\InstrumentSelectionValueObject;

interface TotalInvestedAmountCalculatorServiceInterface
{
    /** @param list<array{instrument:?string,paidAmount:mixed}> $financialInstruments */
    public function calculate(InstrumentSelectionValueObject $selection, array $financialInstruments): InstrumentAmountTotalValueObject;
}
