<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Exception;

use App\BuildPanel\Application\Enum\CodeExceptionEnum;
use RuntimeException;
use Throwable;

class BuildInaugurationColumnsNotFoundException extends RuntimeException
{
    public function __construct(
        string $message = 'As colunas STATUS DE OBRA e DATA DE INAUGURAÇÃO são obrigatórias no Caderno Técnico.',
        int $code = CodeExceptionEnum::BUILD_INAUGURATION_COLUMNS_NOT_FOUND->value,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }
}
