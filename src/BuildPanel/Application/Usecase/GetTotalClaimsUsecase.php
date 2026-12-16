<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Usecase;

use App\BuildPanel\Application\DTO\GetTotalClaimsOutputDTO;
use App\BuildPanel\Application\Interfaces\Usecase\GetTotalClaimsUsecaseInterface;
use App\BuildPanel\Domain\Enum\ClaimStageEnum;
use App\BuildPanel\Domain\Repository\TechnicalNotebookRepositoryInterface;
use Psr\Log\LoggerInterface;

class GetTotalClaimsUsecase implements GetTotalClaimsUsecaseInterface
{
    public function __construct(
        private readonly TechnicalNotebookRepositoryInterface $repository,
        private readonly LoggerInterface $logger,
    ) {}

    public function __invoke(): GetTotalClaimsOutputDTO
    {
        $totalClaims = 0;

        foreach ($this->repository->claimStages() as $rawStage) {
            if ($rawStage === null || $rawStage === '') {
                continue;
            }

            $claimStage = ClaimStageEnum::tryFrom($rawStage);

            if ($claimStage === null) {
                $this->logger->warning('build_panel_overview_unknown_claim_stage', ['stage' => $rawStage]);

                continue;
            }

            if ($claimStage->isClaim()) {
                $totalClaims++;
            }
        }

        return new GetTotalClaimsOutputDTO(totalClaims: $totalClaims);
    }
}
