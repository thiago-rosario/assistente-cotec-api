<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\DTO;

readonly class SearchTechnicalNotebookInputDTO
{
    public function __construct(
        public string $message,
    ) {}
}
