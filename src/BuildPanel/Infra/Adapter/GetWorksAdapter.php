<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Adapter;

use App\BuildPanel\Application\DTO\GetWorksInputDTO;
use App\BuildPanel\Application\DTO\GetWorksOutputDTO;
use App\BuildPanel\Application\Interfaces\Adapter\GetWorksAdapterInterface;
use Illuminate\Support\Arr;

class GetWorksAdapter implements GetWorksAdapterInterface
{
    public function fromArray(array $data): GetWorksInputDTO
    {
        return new GetWorksInputDTO(
            search: $data['search'] ?? null,
            filters: Arr::only($data, ['stage', 'contract', 'municipality', 'territory', 'force', 'build_status']),
            page: (int) ($data['page'] ?? 1),
            perPage: (int) ($data['per_page'] ?? 24),
            sortBy: $data['sort_by'] ?? 'item',
            sortDirection: $data['sort_direction'] ?? 'asc',
            includeFilterOptions: (bool) ($data['include_filter_options'] ?? false),
        );
    }

    public function toArray(GetWorksOutputDTO $dto): array
    {
        $response = [
            'works' => $dto->works,
            'municipalities' => array_map(static fn (array $city): array => [
                'municipality' => $city['municipality'],
                'total_works' => $city['totalWorks'],
            ], $dto->municipalities),
            'pagination' => [
                'current_page' => $dto->currentPage,
                'per_page' => $dto->perPage,
                'total' => $dto->total,
                'last_page' => $dto->lastPage,
            ],
        ];
        if ($dto->filterOptions !== null) {
            $response['filter_options'] = $dto->filterOptions;
        }

        return $response;
    }
}
