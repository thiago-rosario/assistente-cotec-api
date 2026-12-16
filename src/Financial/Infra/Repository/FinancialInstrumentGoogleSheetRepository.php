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
}
