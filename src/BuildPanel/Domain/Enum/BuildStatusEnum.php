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

    public const string NoInformation = 'SEM INFORMAÇÃO';

    /** @return list<string> */
    public static function distributionLabels(): array
    {
        return [self::Inaugurated->value, self::InProgress->value, self::Completed->value, self::Delivered->value, self::Pending->value, self::Suppressed->value, self::Terminated->value, self::NoInformation];
    }
}
