<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\DTO;

readonly class SearchTechnicalNotebookOutputDTO
{
    /**
     * @param  list<array<string, mixed>>  $data
     */
    public function __construct(
        public string $municipality,
        public int $total,
        public array $data,
    ) {}
}
