<?php

declare(strict_types=1);

namespace App\BuildPanel\Domain\Entity;

use DateTimeImmutable;

final readonly class TechnicalNotebookEntity
{
    public function __construct(
        private ?int $item,
        private ?string $stage,
        private string $municipality,
        private ?string $process,
        private ?string $force,
        private ?string $claim,
        private ?string $typology,
        private ?string $typologyObservation,
        private ?float $estimatedValue,
        private ?string $inspection,
        private ?string $seiReport,
        private ?string $landStatus,
        private ?string $landRegularization,
        private ?string $soilStudy,
        private ?string $environmental,
        private ?string $inspectionComment,
        private ?string $claimStage,
        private ?string $biddingSei,
        private ?string $contract,
        private ?string $fiplanInstrument,
        private ?string $buildStatus,
        private ?DateTimeImmutable $inaugurationDate,
    ) {}

    public function municipality(): string
    {
        return $this->municipality;
    }

    /**
     * @return array<string, int|string|float|DateTimeImmutable|null>
     */
    public function details(): array
    {
        return get_object_vars($this);
    }
}
