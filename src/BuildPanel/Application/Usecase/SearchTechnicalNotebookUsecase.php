<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Usecase;

use App\BuildPanel\Application\DTO\SearchTechnicalNotebookInputDTO;
use App\BuildPanel\Application\DTO\SearchTechnicalNotebookOutputDTO;
use App\BuildPanel\Application\Interfaces\Service\MunicipalityExtractorServiceInterface;
use App\BuildPanel\Application\Interfaces\Usecase\SearchTechnicalNotebookUsecaseInterface;
use App\BuildPanel\Domain\Entity\TechnicalNotebookEntity;
use App\BuildPanel\Domain\Repository\TechnicalNotebookRepositoryInterface;

class SearchTechnicalNotebookUsecase implements SearchTechnicalNotebookUsecaseInterface
{
    public function __construct(
        private readonly MunicipalityExtractorServiceInterface $municipalityExtractor,
        private readonly TechnicalNotebookRepositoryInterface $repository,
    ) {}

    public function __invoke(SearchTechnicalNotebookInputDTO $input): ?SearchTechnicalNotebookOutputDTO
    {
        $municipality = $this->municipalityExtractor->extract($input->message);

        if ($municipality === null) {
            return null;
        }

        $data = array_map(
            static fn (TechnicalNotebookEntity $technicalNotebook): array => $technicalNotebook->details(),
            $this->repository->findByMunicipality($municipality),
        );

        return new SearchTechnicalNotebookOutputDTO(
            municipality: $municipality,
            total: count($data),
            data: $data,
        );
    }
}
