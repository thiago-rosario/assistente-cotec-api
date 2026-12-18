<?php

declare(strict_types=1);

namespace App\Financial\Infra\Adapter;

use App\BuildPanel\Domain\Enum\ForceEnum;
use App\Financial\Application\DTO\ForceFilterInputDTO;
use App\Financial\Application\DTO\GetInvestmentsByStageOutputDTO;
use App\Financial\Application\Interfaces\Adapter\GetInvestmentsByStageAdapterInterface;
use App\Financial\Domain\Enum\InvestmentStageEnum;
use App\Financial\Presentation\Presenter\MoneyPresenter;

class GetInvestmentsByStageAdapter implements GetInvestmentsByStageAdapterInterface
{
    public function __construct(
        private readonly MoneyPresenter $moneyPresenter,
    ) {}

    /** @param array{force?: list<string>} $data */
    public function fromArray(array $data): ForceFilterInputDTO
    {
        return new ForceFilterInputDTO(array_map(ForceEnum::from(...), $data['force'] ?? []));
    }

    public function toArray(GetInvestmentsByStageOutputDTO $dto): array
    {
        $result = [];
        foreach ($dto->stages as $stage => $amounts) {
            $row = ['stage' => $stage, 'stage_label' => $stage === InvestmentStageEnum::Unassigned->value ? 'Sem etapa' : 'Etapa '.$stage];
            foreach ($amounts as $key => $amount) {
                $row[$key] = $amount;
                $row[$key.'_formatted'] = $this->moneyPresenter->present($amount);
            }
            $result[] = $row;
        }

        return $result;
    }
}
