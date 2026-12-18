<?php

declare(strict_types=1);

namespace App\BuildPanel\Domain\Repository;

use App\BuildPanel\Domain\Entity\TechnicalNotebookEntity;

interface TechnicalNotebookRepositoryInterface
{
    /**
     * Retorna todos os dados do caderno técnico disponíveis.
     *
     * @return list<TechnicalNotebookEntity>
     */
    public function all(): array;

    /**
     * @return list<string|null> Normalized claim stages in source order, including repeated occurrences.
     */
    public function claimStages(): array;

    /**
     * @return array<int, mixed> Raw rows in source order.
     */
    public function buildInaugurationRecords(): array;

    /**
     * @return list<string|null> FIPLAN instrument references in source order.
     */
    public function fiplanInstruments(): array;

    /**
     * Retorna os dados do caderno técnico de um município.
     *
     * @return list<TechnicalNotebookEntity>
     */
    public function findByMunicipality(string $municipality): array;

    /** @return list<array{instrument: string|null, force: mixed}> */
    public function fiplanInstrumentsWithForces(): array;

    /** @return list<array{contract:?string,instrument:?string}> */
    public function fiplanInstrumentsWithContracts(): array;

    /** @return list<array{instrument:?string, force:mixed, stage:mixed}> */
    public function fiplanInstrumentsWithStages(): array;
}
