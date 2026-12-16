<?php

declare(strict_types=1);

namespace App\BuildPanel\Domain\Enum;

enum ForceEnum: string
{
    case PcPm = 'PC-PM';
    case Pm = 'PM';
    case Pc = 'PC';
    case Cbm = 'CBM';
    case Dpt = 'DPT';
    case Ssp = 'SSP';

    public static function normalize(string $value): string
    {
        return strtoupper(preg_replace('/\s*-\s*/u', '-', mb_trim($value)) ?? '');
    }
}
