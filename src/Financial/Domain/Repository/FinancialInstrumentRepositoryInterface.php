<?php

declare(strict_types=1);

namespace App\Financial\Domain\Repository;

interface FinancialInstrumentRepositoryInterface
{
    /**
     * @return list<array{instrument: string|null, paidAmount: mixed}>
     */
    public function all(): array;

    /** @return list<array{instrument: string|null, initialAmount: mixed}> */
    public function initialAmounts(): array;

    /** @return list<array{instrument: string|null, initialAmount: mixed, currentAmount: mixed}> */
    public function initialAndCurrentAmounts(): array;
}
