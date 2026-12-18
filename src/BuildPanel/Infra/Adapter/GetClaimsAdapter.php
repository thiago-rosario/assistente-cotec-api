<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Adapter;

use App\BuildPanel\Application\DTO\GetClaimsInputDTO;
use App\BuildPanel\Application\DTO\GetClaimsOutputDTO;
use App\BuildPanel\Application\Interfaces\Adapter\GetClaimsAdapterInterface;
use Illuminate\Support\Arr;

class GetClaimsAdapter implements GetClaimsAdapterInterface
{
    public function fromArray(array $data): GetClaimsInputDTO
    {
        return new GetClaimsInputDTO(
            search: $data['search'] ?? null,
            filters: Arr::only($data, ['municipality', 'force', 'typology', 'inspection', 'land_status', 'land_regularization', 'environmental']),
            page: (int) ($data['page'] ?? 1),
            perPage: (int) ($data['per_page'] ?? 24),
            sortBy: $data['sort_by'] ?? 'municipality',
            sortDirection: $data['sort_direction'] ?? 'asc',
            includeFilterOptions: (bool) ($data['include_filter_options'] ?? false),
        );
    }

    public function toArray(GetClaimsOutputDTO $dto): array
    {
        $response = [
            'claims' => $dto->claims,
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
