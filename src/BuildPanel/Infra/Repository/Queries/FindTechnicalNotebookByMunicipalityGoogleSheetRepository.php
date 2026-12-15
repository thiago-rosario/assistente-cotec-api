<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Repository\Queries;

use App\BuildPanel\Domain\Entity\TechnicalNotebookEntity;
use App\BuildPanel\Infra\Trait\NormalizesGoogleSheetText;
use Illuminate\Support\Str;

class FindTechnicalNotebookByMunicipalityGoogleSheetRepository
{
    use NormalizesGoogleSheetText;

    public function __construct(
        private readonly FindAllTechnicalNotebookGoogleSheetRepository $findAllRepository,
    ) {}

    /**
     * @return list<TechnicalNotebookEntity>
     */
    public function findByMunicipality(string $municipality): array
    {
        return array_values(array_filter(
            $this->findAllRepository->findAllSheet(),
            fn (TechnicalNotebookEntity $technicalNotebook): bool => $this->municipalitiesMatch($technicalNotebook->municipality(), $municipality),
        ));
    }

    private function municipalitiesMatch(string $candidate, string $municipality): bool
    {
        $normalizedCandidate = $this->normalizeMunicipality($candidate);
        $normalizedMunicipality = $this->normalizeMunicipality($municipality);

        if ($normalizedCandidate === '' || $normalizedMunicipality === '') {
            return false;
        }

        if ($normalizedCandidate === $normalizedMunicipality) {
            return true;
        }

        $allowedDistance = $this->allowedMunicipalityDistance($normalizedMunicipality);

        return $allowedDistance > 0
            && levenshtein($normalizedCandidate, $normalizedMunicipality) <= $allowedDistance;
    }

    private function normalizeMunicipality(string $value): string
    {
        return Str::of($this->normalize($value))
            ->replaceMatches('/\b(d[aeo]s?)\b/', ' ')
            ->replaceMatches('/\s+/', ' ')
            ->trim()
            ->toString();
    }

    private function allowedMunicipalityDistance(string $normalizedMunicipality): int
    {
        $length = mb_strlen($normalizedMunicipality);

        return match (true) {
            $length >= 12 => 2,
            $length >= 5 => 1,
            default => 0,
        };
    }
}
