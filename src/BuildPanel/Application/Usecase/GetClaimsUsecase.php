<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Usecase;

use App\BuildPanel\Application\DTO\GetClaimsInputDTO;
use App\BuildPanel\Application\DTO\GetClaimsOutputDTO;
use App\BuildPanel\Application\Interfaces\Mapper\TechnicalNotebookSheetMapperInterface;
use App\BuildPanel\Application\Interfaces\Usecase\GetClaimsUsecaseInterface;
use App\BuildPanel\Application\Trait\FiltersClaimsTrait;
use App\BuildPanel\Domain\Enum\ClaimStageEnum;
use App\BuildPanel\Domain\Enum\ForceEnum;
use App\BuildPanel\Domain\Repository\ClaimsRepositoryInterface;
use App\Financial\Domain\ValueObject\MonetaryAmountValueObject;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Psr\Log\LoggerInterface;

class GetClaimsUsecase implements GetClaimsUsecaseInterface
{
    use FiltersClaimsTrait;

    public function __construct(
        private readonly ClaimsRepositoryInterface $repository,
        private readonly TechnicalNotebookSheetMapperInterface $mapper,
        private readonly LoggerInterface $logger,
    ) {}

    public function __invoke(GetClaimsInputDTO $input): GetClaimsOutputDTO
    {
        $filters = array_map($this->normalized(...), $input->filters);
        $search = $this->normalized($input->search);
        $options = $input->includeFilterOptions ? array_fill_keys(array_keys(self::OptionFields), []) : null;
        $claims = [];

        foreach ($this->repository->notebookRecords() as $record) {
            $row = $record['record']->details();
            $sheetRow = $record['sheetRow'];
            $stage = $this->mapper->fromClaimStageCell($row['claimStage']);
            $classification = ClaimStageEnum::tryFrom($stage ?? '');
            if ($stage !== null && $classification === null) {
                $this->logger->warning('build_panel_claims_unknown_stage', ['sheet_row' => $sheetRow]);
            }
            if (! $classification?->isClaim()) {
                continue;
            }

            $amount = MonetaryAmountValueObject::from($record['estimatedAmount']);
            if ($amount === null && filled($record['estimatedAmount'])) {
                $this->logger->warning('build_panel_claims_invalid_estimate', ['sheet_row' => $sheetRow]);
            }
            $force = ForceEnum::normalize($row['force'] ?? '');
            if ($force !== '' && ForceEnum::tryFrom($force) === null) {
                $this->logger->warning('build_panel_claims_unknown_force', ['sheet_row' => $sheetRow]);
            }
            $city = Str::upper(Str::squish($row['municipality']));
            $claim = [
                'sheet_row' => $sheetRow,
                'municipality' => $city === '' ? null : $city,
                'force' => $force === '' ? null : $force,
                'typology' => $row['typology'],
                'typology_observation' => $row['typologyObservation'],
                'inspection' => $row['inspection'],
                'land_status' => $row['landStatus'],
                'land_regularization' => $row['landRegularization'],
                'environmental' => $row['environmental'],
                'sei_process' => $row['process'],
                'sei_report' => $row['seiReport'],
                'estimated_amount' => $amount?->toDecimal(),
            ];

            if ($options !== null) {
                foreach (self::OptionFields as $name => $field) {
                    $key = $this->normalized($claim[$field]);
                    if ($key !== '' && $key !== 'TODOS') {
                        $options[$name][$key] ??= $claim[$field];
                    }
                }
            }
            if ($this->matchesClaim($claim, $filters, $search)) {
                $claims[$sheetRow] = $claim;
            }
        }

        $this->sortClaims($claims, $input);
        $total = count($claims);
        $items = $input->page > $total ? [] : collect($claims)->forPage($input->page, $input->perPage)->values();
        $page = new LengthAwarePaginator($items, $total, $input->perPage, $input->page);

        return new GetClaimsOutputDTO(
            claims: $page->items(),
            currentPage: $page->currentPage(),
            perPage: $page->perPage(),
            total: $page->total(),
            lastPage: $page->lastPage(),
            filterOptions: $options === null ? null : array_map('array_values', $options),
        );
    }
}
