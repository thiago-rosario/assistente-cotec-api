<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Repository;

use App\BuildPanel\Domain\Repository\ClaimsRepositoryInterface;
use App\BuildPanel\Infra\Repository\Queries\FindClaimsGoogleSheetRepository;

final readonly class ClaimsGoogleSheetRepository implements ClaimsRepositoryInterface
{
    public function __construct(
        private FindClaimsGoogleSheetRepository $findClaimsRepository,
    ) {}

    public function notebookRecords(): array
    {
        return $this->findClaimsRepository->notebookRecords();
    }
}
