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
     * Retorna os dados do caderno técnico de um município.
     *
     * @return list<TechnicalNotebookEntity>
     */
    public function findByMunicipality(string $municipality): array;
}
