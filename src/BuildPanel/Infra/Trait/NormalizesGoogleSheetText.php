<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Trait;

use Illuminate\Support\Str;

trait NormalizesGoogleSheetText
{
    private function normalize(string $value): string
    {
        return Str::of($value)
            ->trim()
            ->lower()
            ->ascii()
            ->replaceMatches('/\s+/', ' ')
            ->toString();
    }
}
