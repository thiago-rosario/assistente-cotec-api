<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Repository;

use App\BuildPanel\Domain\Repository\TechnicalNotebookRepositoryInterface;
use App\BuildPanel\Infra\Repository\Queries\FindAllTechnicalNotebookGoogleSheetRepository;
use App\BuildPanel\Infra\Repository\Queries\FindTechnicalNotebookBuildInaugurationRecordsGoogleSheetRepository;
use App\BuildPanel\Infra\Repository\Queries\FindTechnicalNotebookByMunicipalityGoogleSheetRepository;
use App\BuildPanel\Infra\Repository\Queries\FindTechnicalNotebookClaimStagesGoogleSheetRepository;

final readonly class TechnicalNotebookGoogleSheetRepository implements TechnicalNotebookRepositoryInterface
{
    public function __construct(
        private FindAllTechnicalNotebookGoogleSheetRepository $findAllRepository,
        private FindTechnicalNotebookByMunicipalityGoogleSheetRepository $findByMunicipalityRepository,
        private FindTechnicalNotebookClaimStagesGoogleSheetRepository $findClaimStagesRepository,
        private FindTechnicalNotebookBuildInaugurationRecordsGoogleSheetRepository $findBuildInaugurationRecordsRepository,
    ) {}

    public function all(): array
    {
        return $this->findAllRepository->findAllSheet();
    }

    public function claimStages(): array
    {
        return $this->findClaimStagesRepository->claimStages();
    }

    public function buildInaugurationRecords(): array
    {
        return $this->findBuildInaugurationRecordsRepository->buildInaugurationRecords();
    }

    public function findByMunicipality(string $municipality): array
    {
        return $this->findByMunicipalityRepository->findByMunicipality($municipality);
    }
}
