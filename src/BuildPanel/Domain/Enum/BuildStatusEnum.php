<?php

declare(strict_types=1);

namespace App\BuildPanel\Domain\Enum;

enum BuildStatusEnum: string
{
    case InProgress = 'EM EXECUÇÃO';
    case Inaugurated = 'INAUGURADA';
    case Completed = 'CONCLUÍDA';
    case Delivered = 'ENTREGUE';
    case Suppressed = 'SUPRIMIDA';
    case Pending = 'PENDÊNCIA';
    case Terminated = 'CT. RESCINDIDO';
}
