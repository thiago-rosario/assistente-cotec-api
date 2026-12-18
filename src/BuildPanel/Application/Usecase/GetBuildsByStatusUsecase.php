<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Usecase;

use App\BuildPanel\Application\DTO\GetBuildsByStatusOutputDTO;
use App\BuildPanel\Application\Interfaces\Usecase\GetBuildsByStatusUsecaseInterface;
use App\BuildPanel\Domain\Enum\BuildStatusEnum;
use App\BuildPanel\Domain\Enum\ClaimStageEnum;
use App\BuildPanel\Domain\Enum\ForceEnum;
use App\BuildPanel\Domain\Repository\WorksRepositoryInterface;
use App\Financial\Application\DTO\ForceFilterInputDTO;
use Illuminate\Support\Str;
use Psr\Log\LoggerInterface;

class GetBuildsByStatusUsecase implements GetBuildsByStatusUsecaseInterface
{
    public function __construct(private readonly WorksRepositoryInterface $repository, private readonly LoggerInterface $logger) {}

    public function __invoke(ForceFilterInputDTO $input): GetBuildsByStatusOutputDTO
    {
        $counts = array_fill_keys(BuildStatusEnum::distributionLabels(), 0);
        $forces = array_column($input->forces, 'value');
        foreach ($this->repository->buildStatusRecords() as $row) {
            if (! ClaimStageEnum::representsBuild($row['claimStage']) || $row['item'] === null || Str::upper($row['item']) === 'ITEM') {
                continue;
            }
            if ($forces !== [] && ! in_array(ForceEnum::normalize($row['force'] ?? ''), $forces, true)) {
                continue;
            }
            $status = Str::upper(Str::squish($row['status'] ?? ''));
            if (! isset($counts[$status])) {
                if ($status !== '') {
                    $this->logger->warning('build_unknown_status', ['item' => $row['item'], 'status' => $status]);
                }
                $status = BuildStatusEnum::NoInformation;
            }
            $counts[$status]++;
        }
        $total = array_sum($counts);
        $statuses = [];
        foreach ($counts as $status => $count) {
            $statuses[] = ['status' => $status, 'total' => $count, 'percentage' => $total === 0 ? 0.0 : round(100 * $count / $total, 2)];
        }

        return new GetBuildsByStatusOutputDTO($total, $statuses);
    }
}
