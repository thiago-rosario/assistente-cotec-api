<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Trait;

use App\BuildPanel\Application\DTO\GetWorksInputDTO;
use Brick\Math\BigDecimal;
use Illuminate\Support\Str;

trait FiltersWorksTrait
{
    private const array OptionFields = [
        'stages' => 'stage', 'contracts' => 'contract', 'municipalities' => 'municipality',
        'territories' => 'territory', 'forces' => 'force', 'build_statuses' => 'build_status',
    ];

    private function normalized(?string $value): string
    {
        return Str::upper(Str::ascii(Str::squish($value ?? '')));
    }

    /**
     * @param  list<array{municipality:?string,territory:?string}>  $rows
     * @return array<string,?string>
     */
    private function territoryIndex(array $rows): array
    {
        $index = [];
        foreach ($rows as $row) {
            $city = $this->normalized($row['municipality']);
            $territory = $this->normalized($row['territory']);
            if ($city !== '' && $territory !== '') {
                $index[$city][$territory] ??= Str::squish($row['territory']);
            }
        }

        return array_map(static fn (array $matches): ?string => count($matches) === 1 ? reset($matches) : null, $index);
    }

    /**
     * @param  array<string,string|int|null>  $work
     * @param  array<string,string>  $filters
     */
    private function matchesWork(array $work, array $filters, string $search): bool
    {
        foreach ($filters as $field => $value) {
            if ($this->normalized($work[$field]) !== $value) {
                return false;
            }
        }
        if ($search === '') {
            return true;
        }

        foreach (['item', 'contract', 'sei_bidding', 'municipality', 'force', 'build_status'] as $field) {
            if (str_contains($this->normalized((string) $work[$field]), $search)) {
                return true;
            }
        }

        return false;
    }

    /** @param list<array<string,string|int|null>> $works */
    private function sortWorks(array &$works, GetWorksInputDTO $input): void
    {
        $field = $input->sortBy;
        $direction = $input->sortDirection === 'desc' ? -1 : 1;
        $financial = in_array($field, ['current_amount', 'paid_amount', 'balance'], true);
        $keys = [];
        foreach ($works as $position => $work) {
            $value = $work[$field];
            $keys[$position] = match (true) {
                $value === null, $field === 'item' => $value,
                $financial => BigDecimal::of($value),
                default => $this->normalized($value),
            };
        }

        uksort($works, static function (int $first, int $second) use ($keys, $direction, $financial): int {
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
