<?php

declare(strict_types=1);

namespace App\Financial\Domain\Enum;

enum InvestmentStageEnum: string
{
    case First = 'I';
    case Second = 'II';
    case Third = 'III';
    case Fourth = 'IV';
    case Fifth = 'V';
    case Sixth = 'VI';
    case Seventh = 'VII';
    case Unassigned = 'SEM ETAPA';

    public static function fromSheet(mixed $value): ?self
    {
        return is_string($value) ? self::tryFrom(mb_strtoupper(preg_replace('/\s+/u', ' ', mb_trim($value)) ?? '')) : null;
    }
}
