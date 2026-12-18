<?php

declare(strict_types=1);

namespace App\BuildPanel\Domain\Enum;

enum ClaimStageEnum: string
{
    case CLAIM = 'PLEITO';
    case PROINFRA_CLAIM = 'PLEITO-PROINFRA';
    case AWARDED = 'LICITADO';
    case IN_BIDDING = 'EM LICITAÇÃO';

    public function isClaim(): bool
    {
        return match ($this) {
            self::CLAIM, self::PROINFRA_CLAIM => true,
            self::AWARDED, self::IN_BIDDING => false,
        };
    }

    public static function representsBuild(?string $value): bool
    {
        return mb_strtoupper(mb_trim($value ?? '')) === self::AWARDED->value;
    }
}
