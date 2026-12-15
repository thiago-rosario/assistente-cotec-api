<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Repository;

use App\BuildPanel\Domain\Repository\TechnicalNotebookRepositoryInterface;
use App\BuildPanel\Infra\Repository\Queries\FindAllTechnicalNotebookGoogleSheetRepository;
use App\BuildPanel\Infra\Repository\Queries\FindTechnicalNotebookByMunicipalityGoogleSheetRepository;

final readonly class TechnicalNotebookGoogleSheetRepository implements TechnicalNotebookRepositoryInterface
{
    public function __construct(
        private FindAllTechnicalNotebookGoogleSheetRepository $findAllRepository,
        private FindTechnicalNotebookByMunicipalityGoogleSheetRepository $findByMunicipalityRepository,
    ) {}

    public function all(): array
    {
        return $this->findAllRepository->findAllSheet();
    }

    public function findByMunicipality(string $municipality): array
    {
        return $this->findByMunicipalityRepository->findByMunicipality($municipality);
    }
}
