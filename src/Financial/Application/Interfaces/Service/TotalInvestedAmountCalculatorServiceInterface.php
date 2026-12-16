<?php

declare(strict_types=1);

namespace App\Financial\Application\Interfaces\Service;

use App\Financial\Domain\ValueObject\InstrumentAmountTotal;
use App\Financial\Domain\ValueObject\InstrumentSelection;

interface TotalInvestedAmountCalculatorServiceInterface
{
    /** @param list<array{instrument:?string,paidAmount:mixed}> $financialInstruments */
    public function calculate(InstrumentSelection $selection, array $financialInstruments): InstrumentAmountTotal;
}
