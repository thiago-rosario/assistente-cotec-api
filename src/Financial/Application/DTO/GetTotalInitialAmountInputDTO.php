<?php

declare(strict_types=1);

namespace App\Financial\Application\DTO;

use App\BuildPanel\Domain\Enum\ForceEnum;

readonly class GetTotalInitialAmountInputDTO
{
    /** @param list<ForceEnum> $forces */
    public function __construct(
        public array $forces
    ){}
}
