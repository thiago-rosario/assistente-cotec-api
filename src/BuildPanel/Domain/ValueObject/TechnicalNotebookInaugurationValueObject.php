<?php

declare(strict_types=1);

namespace App\BuildPanel\Domain\ValueObject;

final readonly class TechnicalNotebookInaugurationValueObject
{
    public function __construct(
        public ?string $buildStatus,
        public mixed $inaugurationDate,
    ) {}

    public function isReadyForInauguration(): bool
    {
        return $this->buildStatus === 'CONCLUÍDA' && $this->inaugurationDate === null;
    }
}
