<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Repository;

use App\BuildPanel\Domain\Repository\ForceDistributionRepositoryInterface;
use App\BuildPanel\Infra\Repository\Queries\FindTechnicalNotebookForceDistributionGoogleSheetRepository;

final readonly class ForceDistributionGoogleSheetRepository implements ForceDistributionRepositoryInterface
{
    public function __construct(
        private FindTechnicalNotebookForceDistributionGoogleSheetRepository $findForceDistributionRepository,
    ) {}

    public function forceDistributionRecords(): array
    {
        return $this->findForceDistributionRepository->forceDistributionRecords();
    }
}
