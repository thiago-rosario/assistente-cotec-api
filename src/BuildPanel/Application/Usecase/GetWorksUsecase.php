<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Usecase;

use App\BuildPanel\Application\DTO\GetWorksInputDTO;
use App\BuildPanel\Application\DTO\GetWorksOutputDTO;
use App\BuildPanel\Application\Interfaces\Usecase\GetWorksUsecaseInterface;
use App\BuildPanel\Application\Trait\FiltersWorksTrait;
use App\BuildPanel\Application\Trait\ResolvesWorkAmountsTrait;
use App\BuildPanel\Domain\Enum\ClaimStageEnum;
use App\BuildPanel\Domain\Enum\ForceEnum;
use App\BuildPanel\Domain\Repository\WorksRepositoryInterface;
use App\Financial\Domain\Repository\FinancialInstrumentRepositoryInterface;
use App\Financial\Domain\ValueObject\InstrumentAmountIndexValueObject;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Psr\Log\LoggerInterface;

class GetWorksUsecase implements GetWorksUsecaseInterface
{
    use FiltersWorksTrait;
    use ResolvesWorkAmountsTrait;

    public function __construct(
        private readonly WorksRepositoryInterface $repository,
        private readonly FinancialInstrumentRepositoryInterface $financialRepository,
        private readonly LoggerInterface $logger,
    ) {}

    public function __invoke(GetWorksInputDTO $input): GetWorksOutputDTO
    {
        $records = $this->repository->notebookRecords();
        $territories = $this->territoryIndex($this->repository->territories());
        $links = [];
        $eligible = [];

        foreach ($records as $record) {
            $row = $record->details();
            if ($this->normalized($row['claimStage']) !== ClaimStageEnum::AWARDED->value) {
                continue;
            }

            $instrument = InstrumentAmountIndexValueObject::normalizeInstrument($row['fiplanInstrument']);
            if (ctype_digit($instrument)) {
                $links[$instrument] = ($links[$instrument] ?? 0) + 1;
            }
            $city = Str::upper(Str::squish($record->municipality()));
            $eligible[] = [
                'item' => $row['item'],
                'contract' => $row['contract'],
                'sei_bidding' => $row['biddingSei'],
                'municipality' => $city === '' ? null : $city,
                'force' => $row['force'] === null ? null : ForceEnum::normalize($row['force']),
                'build_status' => $row['buildStatus'] === null ? null : Str::upper(Str::squish($row['buildStatus'])),
                'stage' => $row['stage'],
                'territory' => $territories[$this->normalized($city)] ?? null,
                'instrument' => $instrument,
            ];
        }

        $amounts = $this->amountsByInstrument($this->financialRepository->currentAndPaidAmounts(), $links);
        $filters = array_map($this->normalized(...), $input->filters);
        $search = $this->normalized($input->search);
        $options = $input->includeFilterOptions ? array_fill_keys(array_keys(self::OptionFields), []) : null;
        $works = [];
        $municipalities = [];

        foreach ($eligible as $work) {
            if ($options !== null) {
                foreach (self::OptionFields as $name => $field) {
                    $key = $this->normalized($work[$field]);
                    if ($key !== '' && $key !== 'TODOS') {
                        $options[$name][$key] ??= $work[$field];
                    }
                }
            }
            if (! $this->matchesWork($work, $filters, $search)) {
                continue;
            }

            $city = $this->normalized($work['municipality']);
            if ($city !== '') {
                $municipalities[$city] ??= ['municipality' => $work['municipality'], 'totalWorks' => 0];
                $municipalities[$city]['totalWorks']++;
            }

            $work += $amounts[$work['instrument']] ?? ['current_amount' => null, 'paid_amount' => null, 'balance' => null];
            unset($work['instrument'], $work['stage'], $work['territory']);
            $works[] = $work;
        }

        $this->sortWorks($works, $input);
        $total = count($works);
        $items = $input->page > $total ? [] : collect($works)->forPage($input->page, $input->perPage)->values();
        $page = new LengthAwarePaginator($items, $total, $input->perPage, $input->page);

        return new GetWorksOutputDTO(
            works: $page->items(),
            municipalities: array_values($municipalities),
            currentPage: $page->currentPage(),
            perPage: $page->perPage(),
            total: $page->total(),
            lastPage: $page->lastPage(),
            filterOptions: $options === null ? null : array_map('array_values', $options),
        );
    }
}
