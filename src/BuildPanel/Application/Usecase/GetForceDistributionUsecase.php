<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Usecase;

use App\BuildPanel\Application\DTO\GetForceDistributionOutputDTO;
use App\BuildPanel\Application\Interfaces\Mapper\TechnicalNotebookSheetMapperInterface;
use App\BuildPanel\Application\Interfaces\Usecase\GetForceDistributionUsecaseInterface;
use App\BuildPanel\Domain\Enum\ClaimStageEnum;
use App\BuildPanel\Domain\Enum\ForceEnum;
use App\BuildPanel\Domain\Repository\ForceDistributionRepositoryInterface;
use App\Financial\Domain\Repository\FinancialInstrumentRepositoryInterface;
use App\Financial\Domain\ValueObject\InstrumentAmountIndexValueObject;
use App\Financial\Domain\ValueObject\MonetaryAmountValueObject;
use Psr\Log\LoggerInterface;

class GetForceDistributionUsecase implements GetForceDistributionUsecaseInterface
{
    public function __construct(
        private readonly ForceDistributionRepositoryInterface $notebook,
        private readonly FinancialInstrumentRepositoryInterface $financial,
        private readonly TechnicalNotebookSheetMapperInterface $mapper,
        private readonly LoggerInterface $logger,
    ) {}

    public function __invoke(): GetForceDistributionOutputDTO
    {
        $claims = array_fill_keys(array_column(ForceEnum::cases(), 'value'), 0);
        $estimates = [];
        $owners = [];
        $linked = [];

        foreach ($this->notebook->forceDistributionRecords() as $row) {
            $force = ForceEnum::tryFrom(ForceEnum::normalize($row['force'] ?? ''))?->value;
            $instrument = InstrumentAmountIndexValueObject::normalizeInstrument($row['instrument']);
            if ($instrument !== '') {
                $owners[$instrument][$force ?? ''] = true;
            }
            if ($force === null) {
                $this->logger->warning('build_panel_distribution_unknown_force', ['force' => $row['force'], 'instrument' => $instrument]);

                continue;
            }
            if ($instrument !== '') {
                $linked[$force] = true;
            }

            $stage = $this->mapper->fromClaimStageCell($row['stage']);
            if (! ClaimStageEnum::tryFrom($stage ?? '')?->isClaim()) {
                continue;
            }

            $claims[$force]++;
            $amount = MonetaryAmountValueObject::from($row['estimatedAmount']);
            if ($amount === null) {
                $this->logger->warning('build_panel_distribution_invalid_estimate', ['force' => $force]);

                continue;
            }
            $estimates[$force] = ($estimates[$force] ?? MonetaryAmountValueObject::zero())->plus($amount);
        }

        $investments = $this->investmentsByForce($owners);
        $forces = [];
        foreach ($claims as $force => $count) {
            $forces[] = [
                'force' => $force,
                'totalClaims' => $count,
                'estimatedAmount' => $count === 0 ? '0.00' : ($estimates[$force] ?? null)?->toDecimal(),
                'investedAmount' => isset($linked[$force]) ? ($investments[$force] ?? null)?->toDecimal() : '0.00',
            ];
        }

        return new GetForceDistributionOutputDTO($forces);
    }

    /**
     * @param  array<array-key,array<string,true>>  $owners
     * @return array<string,MonetaryAmountValueObject>
     */
    private function investmentsByForce(array $owners): array
    {
        $payments = InstrumentAmountIndexValueObject::build($this->financial->all(), $owners, 'paidAmount');
        $totals = [];
        foreach ($owners as $instrument => $forces) {
            $context = ['instrument' => (string) $instrument, 'forces' => array_keys($forces)];
            if (count($forces) > 1) {
                $this->logger->warning('build_panel_distribution_shared_instrument', $context);

                continue;
            }
            $force = array_key_first($forces);
            if ($force === '') {
                continue;
            }
            $payment = $payments[$instrument] ?? null;
            if ($payment === null) {
                $this->logger->warning('build_panel_distribution_missing_instrument', $context);

                continue;
            }
            if ($payment['invalid']) {
                $this->logger->warning('build_panel_distribution_invalid_payment', $context);
            }
            if ($payment['conflicting']) {
                $this->logger->warning('build_panel_distribution_conflicting_payment', $context);

                continue;
            }
            if ($payment['amount'] !== null) {
                $totals[$force] = ($totals[$force] ?? MonetaryAmountValueObject::zero())->plus($payment['amount']);
            }
        }

        return $totals;
    }
}
