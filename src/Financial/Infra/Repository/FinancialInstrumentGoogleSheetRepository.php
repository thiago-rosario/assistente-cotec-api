<?php

declare(strict_types=1);

namespace App\Financial\Infra\Repository;

use App\Financial\Domain\Repository\FinancialInstrumentRepositoryInterface;
use App\Financial\Infra\Repository\Queries\FindAllFinancialInstrumentGoogleSheetRepository;

final readonly class FinancialInstrumentGoogleSheetRepository implements FinancialInstrumentRepositoryInterface
{
    public function __construct(
        private FindAllFinancialInstrumentGoogleSheetRepository $findAllRepository,
    ) {}

    public function all(): array
    {
        return $this->findAllRepository->findAll();
    }

    /** @return list<array{instrument: string|null, initialAmount: mixed}> */
    public function initialAmounts(): array
    {
        return $this->findAllRepository->initialAmounts();
    }

    /** @return list<array{instrument: string|null, initialAmount: mixed, currentAmount: mixed}> */
    public function initialAndCurrentAmounts(): array
    {
        return $this->findAllRepository->initialAndCurrentAmounts();
    }

    /** @return list<array{instrument: string|null, currentAmount: mixed}> */
    public function currentAmounts(): array
    {
        return $this->findAllRepository->currentAmounts();
    }

    /** @return list<array{instrument: string|null, currentAmount: mixed, paidAmount: mixed}> */
    public function currentAndPaidAmounts(): array
    {
        return $this->findAllRepository->currentAndPaidAmounts();
    }

    /** @return list<array{instrument:?string, initialAmount:mixed,currentAmount:mixed,paidAmount:mixed}> */
    public function investmentAmounts(): array
    {
        return $this->findAllRepository->investmentAmounts();
    }
}
