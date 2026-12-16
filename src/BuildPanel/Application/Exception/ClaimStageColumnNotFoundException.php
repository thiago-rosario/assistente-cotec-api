<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Exception;

use App\BuildPanel\Application\Enum\CodeExceptionEnum;
use RuntimeException;
use Throwable;

class ClaimStageColumnNotFoundException extends RuntimeException
{
    public function __construct(
        string $message = 'A coluna ETAPA PLEITO não foi localizada no Caderno Técnico.',
        int $code = CodeExceptionEnum::CLAIM_STAGE_COLUMN_NOT_FOUND->value,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }
}
