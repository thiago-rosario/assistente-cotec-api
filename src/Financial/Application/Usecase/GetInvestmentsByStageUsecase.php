<?php

declare(strict_types=1);

namespace App\Financial\Application\Usecase;

use App\BuildPanel\Domain\Repository\TechnicalNotebookRepositoryInterface;
use App\Financial\Application\DTO\ForceFilterInputDTO;
use App\Financial\Application\DTO\GetInvestmentsByStageOutputDTO;
use App\Financial\Application\Interfaces\Usecase\GetInvestmentsByStageUsecaseInterface;
use App\Financial\Domain\Enum\InvestmentStageEnum;
use App\Financial\Domain\Repository\FinancialInstrumentRepositoryInterface;
use App\Financial\Domain\ValueObject\InstrumentAmountIndexValueObject;
use App\Financial\Domain\ValueObject\InstrumentSelectionValueObject;
use App\Financial\Domain\ValueObject\MonetaryAmountValueObject;
use Psr\Log\LoggerInterface;

class GetInvestmentsByStageUsecase implements GetInvestmentsByStageUsecaseInterface
{
    public function __construct(
        private readonly TechnicalNotebookRepositoryInterface $technicalNotebookRepository,
        private readonly FinancialInstrumentRepositoryInterface $financialInstrumentRepository,
        private readonly LoggerInterface $logger,
    ) {}

    public function __invoke(ForceFilterInputDTO $input): GetInvestmentsByStageOutputDTO
    {
        $rows = $this->technicalNotebookRepository->fiplanInstrumentsWithStages();
        $stages = $this->stagesByInstrument($rows);
        $selection = InstrumentSelectionValueObject::from($rows, $input->forces);
        if ($selection->unknownForceInstruments !== []) {
            $this->logger->warning('financial_stage_unknown_forces', ['instruments' => $selection->unknownForceInstruments]);
        }
        $records = $this->financialInstrumentRepository->investmentAmounts();
        $indexes = [];
        foreach (['initialAmount', 'currentAmount', 'paidAmount'] as $metric) {
            $indexes[$metric] = InstrumentAmountIndexValueObject::build($records, $selection->linked, $metric);
        }
        $frequencies = array_count_values(array_map(InstrumentAmountIndexValueObject::normalizeInstrument(...), array_column($records, 'instrument')));
        $zero = MonetaryAmountValueObject::zero();
        $totals = array_fill_keys(
            array_column(InvestmentStageEnum::cases(), 'value'),
            $this->indicators($zero, $zero, $zero),
        );

        foreach ($selection->linked as $instrument => $excluded) {
            $context = ['instrument' => (string) $instrument];
            if (($frequencies[$instrument] ?? 0) > 1) {
                $this->logger->warning('financial_stage_duplicate_instrument', $context);
            }
            if ($excluded) {
                $this->logger->warning('financial_stage_excluded_shared_instrument', $context);

                continue;
            }
            if (! isset($indexes['initialAmount'][$instrument])) {
                $this->logger->warning('financial_stage_missing_instrument', $context + ['partial_coverage' => true]);

                continue;
            }
            $amounts = [];
            foreach ($indexes as $metric => $index) {
                $entry = $index[$instrument];
                if ($entry['invalid'] || $entry['conflicting']) {
                    $this->logger->warning('financial_stage_partial_coverage', $context + ['metric' => $metric, 'invalid' => $entry['invalid'], 'conflicting' => $entry['conflicting']]);
                }
                $amounts[$metric] = $entry['invalid'] || $entry['conflicting'] ? null : $entry['amount'];
            }
            $values = $this->indicators($amounts['initialAmount'], $amounts['currentAmount'], $amounts['paidAmount']);
            if ($values['total_amount_to_pay']?->sign() === -1) {
                $this->logger->warning('financial_stage_negative_balance', $context + ['balance' => $values['total_amount_to_pay']->toDecimal()]);
            }
            $owners = $stages[$instrument];
            if (count($owners) !== 1 || isset($owners[''])) {
                $this->logger->warning('financial_stage_unallocated', $context + [
                    'partial_coverage' => true,
                    'stages' => array_keys($owners),
                    'amounts' => array_map(static fn (?MonetaryAmountValueObject $amount): ?string => $amount?->toDecimal(), $values),
                ]);

                continue;
            }
            $stage = array_key_first($owners);
            foreach ($values as $key => $value) {
                if ($value !== null) {
                    $totals[$stage][$key] = $totals[$stage][$key]->plus($value);
                }
            }
        }
        $result = [];
        foreach ($totals as $stage => $values) {
            $result[$stage] = array_map(static fn (MonetaryAmountValueObject $amount): string => $amount->toDecimal(), $values);
        }

        return new GetInvestmentsByStageOutputDTO($result);
    }

    /**
     * @param  list<array{instrument:?string,force:mixed,stage:mixed}>  $rows
     * @return array<array-key,array<string,true>>
     */
    private function stagesByInstrument(array $rows): array
    {
        $stages = [];
        foreach ($rows as $row) {
            $instrument = InstrumentAmountIndexValueObject::normalizeInstrument($row['instrument']);
            if ($instrument === '') {
                continue;
            }
            $stage = InvestmentStageEnum::fromSheet($row['stage']);
            if ($stage === null) {
                $this->logger->warning('financial_unknown_stage', ['instrument' => $instrument, 'stage' => $row['stage']]);
            }
            $stages[$instrument][$stage?->value ?? ''] = true;
        }

        return $stages;
    }

    /** @return array<string,MonetaryAmountValueObject|null> */
    private function indicators(?MonetaryAmountValueObject $initial, ?MonetaryAmountValueObject $current, ?MonetaryAmountValueObject $paid): array
    {
        return [
            'total_initial_amount' => $initial,
            'total_current_amount' => $current,
            'total_addendum_amount' => $initial === null ? null : $current?->minus($initial),
            'total_invested_amount' => $paid,
            'total_amount_to_pay' => $paid === null ? null : $current?->minus($paid),
        ];
    }
}
