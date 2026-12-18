<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Repository;

use App\BuildPanel\Domain\Repository\TechnicalNotebookRepositoryInterface;
use App\BuildPanel\Infra\Repository\Queries\FindAllTechnicalNotebookGoogleSheetRepository;
use App\BuildPanel\Infra\Repository\Queries\FindTechnicalNotebookBuildInaugurationRecordsGoogleSheetRepository;
use App\BuildPanel\Infra\Repository\Queries\FindTechnicalNotebookByMunicipalityGoogleSheetRepository;
use App\BuildPanel\Infra\Repository\Queries\FindTechnicalNotebookClaimStagesGoogleSheetRepository;
use App\BuildPanel\Infra\Repository\Queries\FindTechnicalNotebookFiplanInstrumentsGoogleSheetRepository;

final readonly class TechnicalNotebookGoogleSheetRepository implements TechnicalNotebookRepositoryInterface
{
    public function __construct(
        private FindAllTechnicalNotebookGoogleSheetRepository $findAllRepository,
        private FindTechnicalNotebookByMunicipalityGoogleSheetRepository $findByMunicipalityRepository,
        private FindTechnicalNotebookClaimStagesGoogleSheetRepository $findClaimStagesRepository,
        private FindTechnicalNotebookBuildInaugurationRecordsGoogleSheetRepository $findBuildInaugurationRecordsRepository,
        private FindTechnicalNotebookFiplanInstrumentsGoogleSheetRepository $findFiplanInstrumentsRepository,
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

    public function fiplanInstruments(): array
    {
        return $this->findFiplanInstrumentsRepository->fiplanInstruments();
    }

    public function findByMunicipality(string $municipality): array
    {
        return $this->findByMunicipalityRepository->findByMunicipality($municipality);
    }

    /** @return list<array{instrument: string|null, force: mixed}> */
    public function fiplanInstrumentsWithForces(): array
    {
        return $this->findFiplanInstrumentsRepository->fiplanInstrumentsWithForces();
    }

    /** @return list<array{contract:?string,instrument:?string}> */
    public function fiplanInstrumentsWithContracts(): array
    {
        return $this->findFiplanInstrumentsRepository->fiplanInstrumentsWithContracts();
    }

    /** @return list<array{instrument:?string, force:mixed, stage:mixed}> */
    public function fiplanInstrumentsWithStages(): array
    {
        return $this->findFiplanInstrumentsRepository->fiplanInstrumentsWithStages();
    }
}
