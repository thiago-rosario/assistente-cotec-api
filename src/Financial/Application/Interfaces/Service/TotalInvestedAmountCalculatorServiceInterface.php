<?php

declare(strict_types=1);

namespace App\Financial\Application\Interfaces\Service;

use App\Financial\Domain\ValueObject\TotalInvestedAmount;

interface TotalInvestedAmountCalculatorServiceInterface
{
    /**
     * @param  list<string|null>  $operationalInstruments
     * @param  list<array{instrument: string|null, paidAmount: mixed}>  $financialInstruments
     */
    public function calculate(array $operationalInstruments, array $financialInstruments): TotalInvestedAmount;
}
