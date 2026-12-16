<?php

declare(strict_types=1);

namespace App\Financial\Application\Interfaces\Service;

use App\BuildPanel\Domain\Enum\ForceEnum;
use App\Financial\Domain\ValueObject\TotalInitialAmountValueObject;

interface TotalInitialAmountCalculatorServiceInterface
{
    /**
     * @param  list<array{instrument: string|null, force:mixed}>  $operationalInstruments
     * @param  list<array{instrument: string|null, initialAmount: mixed}>  $financialInstruments
     * @param  list<ForceEnum>  $forces
     */
    public function calculate(array $operationalInstruments, array $financialInstruments, array $forces): TotalInitialAmountValueObject;
}
