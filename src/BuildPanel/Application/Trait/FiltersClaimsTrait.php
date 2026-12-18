<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Trait;

use App\BuildPanel\Application\DTO\GetClaimsInputDTO;
use Brick\Math\BigDecimal;
use Illuminate\Support\Str;

trait FiltersClaimsTrait
{
    private const array OptionFields = [
        'municipalities' => 'municipality', 'forces' => 'force', 'typologies' => 'typology',
        'inspections' => 'inspection', 'land_statuses' => 'land_status',
        'land_regularizations' => 'land_regularization', 'environmental_options' => 'environmental',
    ];

    private function normalized(?string $value): string
    {
        return Str::upper(Str::ascii(Str::squish($value ?? '')));
    }

    /**
     * @param  array<string,string|int|null>  $claim
     * @param  array<string,string>  $filters
     */
    private function matchesClaim(array $claim, array $filters, string $search): bool
    {
        foreach ($filters as $field => $value) {
            if ($this->normalized($claim[$field]) !== $value) {
                return false;
            }
        }
        if ($search === '') {
            return true;
        }

        foreach (['municipality', 'sei_process', 'typology', 'typology_observation', 'sei_report'] as $field) {
            if (str_contains($this->normalized((string) $claim[$field]), $search)) {
                return true;
            }
        }

        return false;
    }

    /** @param array<int,array<string,string|int|null>> $claims */
    private function sortClaims(array &$claims, GetClaimsInputDTO $input): void
    {
        $field = $input->sortBy;
        $direction = $input->sortDirection === 'desc' ? -1 : 1;
        $financial = $field === 'estimated_amount';
        $keys = [];
        foreach ($claims as $position => $claim) {
            $value = $claim[$field];
            $keys[$position] = match (true) {
                $value === null => $value,
                $financial => BigDecimal::of($value),
                default => $this->normalized($value),
            };
        }

        uksort($claims, static function (int $first, int $second) use ($keys, $direction, $financial): int {
            $left = $keys[$first];
            $right = $keys[$second];
            if ($left === null || $right === null) {
                return (($left === null) <=> ($right === null)) ?: $first <=> $second;
            }

            $comparison = $financial ? $left->compareTo($right) : $left <=> $right;

            return $comparison === 0 ? $first <=> $second : $direction * $comparison;
        });
    }
}
