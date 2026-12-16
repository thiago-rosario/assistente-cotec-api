<?php

declare(strict_types=1);

namespace App\Financial\Application\Usecase;

use App\BuildPanel\Domain\Repository\TechnicalNotebookRepositoryInterface;
use App\Financial\Application\DTO\GetContractValuesComparisonOutputDTO;
use App\Financial\Application\Interfaces\Usecase\GetContractValuesComparisonUsecaseInterface;
use App\Financial\Domain\Repository\FinancialInstrumentRepositoryInterface;
use App\Financial\Domain\ValueObject\InstrumentAmountIndexValueObject;
use App\Financial\Domain\ValueObject\MonetaryAmountValueObject;
use Psr\Log\LoggerInterface;

class GetContractValuesComparisonUsecase implements GetContractValuesComparisonUsecaseInterface
{
    public function __construct(
        private readonly TechnicalNotebookRepositoryInterface $technicalNotebookRepository,
        private readonly FinancialInstrumentRepositoryInterface $financialInstrumentRepository,
        private readonly LoggerInterface $logger,
    ) {}

    public function __invoke(): GetContractValuesComparisonOutputDTO
    {

        $rows = $this->technicalNotebookRepository->fiplanInstrumentsWithContracts();
        $records = $this->financialInstrumentRepository->initialAndCurrentAmounts();
        $totals = [];
        $owners = [];

        foreach ($rows as $row) {
            $contract = $row['contract'];
            if (! preg_match('~^\d+/\d{4}$~D', $contract ?? '')) {
                continue;
            }

            $totals[$contract] ??= ['initialAmount' => null, 'currentAmount' => null];
            $instrument = InstrumentAmountIndexValueObject::normalizeInstrument($row['instrument']);
            if ($instrument !== '') {
                $owners[$instrument][$contract] = true;
            }
        }

        $indexes = [
            'initialAmount' => InstrumentAmountIndexValueObject::build($records, $owners, 'initialAmount'),
            'currentAmount' => InstrumentAmountIndexValueObject::build($records, $owners, 'currentAmount'),
        ];

        foreach ($owners as $instrument => $contracts) {
            $context = ['instrument' => (string) $instrument, 'contracts' => array_keys($contracts)];
            if (count($contracts) > 1) {
                $this->logger->warning('financial_contract_values_shared_instrument', $context);

                continue;
            }
            if (! isset($indexes['initialAmount'][$instrument])) {
                $this->logger->warning('financial_contract_values_missing_instrument', $context);

                continue;
            }

            $contract = array_key_first($contracts);
            foreach ($indexes as $metric => $index) {
                $entry = $index[$instrument];
                if ($entry['invalid']) {
                    $this->logger->warning('financial_contract_values_invalid_amount', $context + ['metric' => $metric]);
                }
                if ($entry['conflicting']) {
                    $this->logger->warning('financial_contract_values_conflicting_amount', $context + ['metric' => $metric]);

                    continue;
                }
                if ($entry['amount'] !== null) {
                    $totals[$contract][$metric] = ($totals[$contract][$metric] ?? MonetaryAmountValueObject::zero())->plus($entry['amount']);
                }
            }
        }

        $result = [];
        foreach ($totals as $contract => $amounts) {
            $result[] = [
                'contract' => $contract,
                'initialAmount' => $amounts['initialAmount']?->toDecimal(),
                'currentAmount' => $amounts['currentAmount']?->toDecimal(),
            ];
        }

        return new GetContractValuesComparisonOutputDTO($result);
    }
}
