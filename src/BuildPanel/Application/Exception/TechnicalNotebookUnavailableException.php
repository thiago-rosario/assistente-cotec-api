<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Exception;

use App\BuildPanel\Application\Enum\CodeExceptionEnum;
use RuntimeException;
use Throwable;

class TechnicalNotebookUnavailableException extends RuntimeException
{
    public function __construct(
        string $message = 'A fonte do Caderno Técnico está indisponível.',
        int $code = CodeExceptionEnum::TECHNICAL_NOTEBOOK_UNAVAILABLE->value,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }
}
