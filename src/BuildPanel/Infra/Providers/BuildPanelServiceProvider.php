<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Providers;

use App\BuildPanel\Application\Interfaces\Adapter\BuildPanelWhatsappMessageAdapterInterface;
use App\BuildPanel\Application\Interfaces\Adapter\GetBuildsByStatusAdapterInterface;
use App\BuildPanel\Application\Interfaces\Adapter\GetClaimsAdapterInterface;
use App\BuildPanel\Application\Interfaces\Adapter\GetForceDistributionAdapterInterface;
use App\BuildPanel\Application\Interfaces\Adapter\GetTotalBuildsInProgressAdapterInterface;
use App\BuildPanel\Application\Interfaces\Adapter\GetTotalBuildsReadyForInaugurationAdapterInterface;
use App\BuildPanel\Application\Interfaces\Adapter\GetTotalClaimsAdapterInterface;
use App\BuildPanel\Application\Interfaces\Adapter\GetTotalInauguratedBuildsAdapterInterface;
use App\BuildPanel\Application\Interfaces\Adapter\GetWorksAdapterInterface;
use App\BuildPanel\Application\Interfaces\Mapper\TechnicalNotebookSheetMapperInterface;
use App\BuildPanel\Application\Interfaces\Service\MunicipalityExtractorServiceInterface;
use App\BuildPanel\Application\Interfaces\Usecase\GetBuildsByStatusUsecaseInterface;
use App\BuildPanel\Application\Interfaces\Usecase\GetClaimsUsecaseInterface;
use App\BuildPanel\Application\Interfaces\Usecase\GetForceDistributionUsecaseInterface;
use App\BuildPanel\Application\Interfaces\Usecase\GetTotalBuildsInProgressUsecaseInterface;
use App\BuildPanel\Application\Interfaces\Usecase\GetTotalBuildsReadyForInaugurationUsecaseInterface;
use App\BuildPanel\Application\Interfaces\Usecase\GetTotalClaimsUsecaseInterface;
use App\BuildPanel\Application\Interfaces\Usecase\GetTotalInauguratedBuildsUsecaseInterface;
use App\BuildPanel\Application\Interfaces\Usecase\GetWorksUsecaseInterface;
use App\BuildPanel\Application\Interfaces\Usecase\SearchTechnicalNotebookUsecaseInterface;
use App\BuildPanel\Application\Service\MunicipalityExtractorService;
use App\BuildPanel\Application\Usecase\GetBuildsByStatusUsecase;
use App\BuildPanel\Application\Usecase\GetClaimsUsecase;
use App\BuildPanel\Application\Usecase\GetForceDistributionUsecase;
use App\BuildPanel\Application\Usecase\GetTotalBuildsInProgressUsecase;
use App\BuildPanel\Application\Usecase\GetTotalBuildsReadyForInaugurationUsecase;
use App\BuildPanel\Application\Usecase\GetTotalClaimsUsecase;
use App\BuildPanel\Application\Usecase\GetTotalInauguratedBuildsUsecase;
use App\BuildPanel\Application\Usecase\GetWorksUsecase;
use App\BuildPanel\Application\Usecase\SearchTechnicalNotebookUsecase;
use App\BuildPanel\Domain\Repository\ClaimsRepositoryInterface;
use App\BuildPanel\Domain\Repository\ForceDistributionRepositoryInterface;
use App\BuildPanel\Domain\Repository\TechnicalNotebookRepositoryInterface;
use App\BuildPanel\Domain\Repository\WorksRepositoryInterface;
use App\BuildPanel\Infra\Adapter\BuildPanelWhatsappMessageAdapter;
use App\BuildPanel\Infra\Adapter\GetBuildsByStatusAdapter;
use App\BuildPanel\Infra\Adapter\GetClaimsAdapter;
use App\BuildPanel\Infra\Adapter\GetForceDistributionAdapter;
use App\BuildPanel\Infra\Adapter\GetTotalBuildsInProgressAdapter;
use App\BuildPanel\Infra\Adapter\GetTotalBuildsReadyForInaugurationAdapter;
use App\BuildPanel\Infra\Adapter\GetTotalClaimsAdapter;
use App\BuildPanel\Infra\Adapter\GetTotalInauguratedBuildsAdapter;
use App\BuildPanel\Infra\Adapter\GetWorksAdapter;
use App\BuildPanel\Infra\Mapper\TechnicalNotebookSheetMapper;
use App\BuildPanel\Infra\Repository\ClaimsGoogleSheetRepository;
use App\BuildPanel\Infra\Repository\ForceDistributionGoogleSheetRepository;
use App\BuildPanel\Infra\Repository\TechnicalNotebookGoogleSheetRepository;
use App\BuildPanel\Infra\Repository\WorksGoogleSheetRepository;
use Illuminate\Support\ServiceProvider;

class BuildPanelServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(GetTotalBuildsReadyForInaugurationUsecaseInterface::class, GetTotalBuildsReadyForInaugurationUsecase::class);
        $this->app->bind(GetForceDistributionUsecaseInterface::class, GetForceDistributionUsecase::class);
        $this->app->bind(GetBuildsByStatusUsecaseInterface::class, GetBuildsByStatusUsecase::class);
        $this->app->bind(GetClaimsUsecaseInterface::class, GetClaimsUsecase::class);
        $this->app->bind(GetWorksUsecaseInterface::class, GetWorksUsecase::class);
        $this->app->bind(GetTotalClaimsUsecaseInterface::class, GetTotalClaimsUsecase::class);
        $this->app->bind(GetTotalInauguratedBuildsUsecaseInterface::class, GetTotalInauguratedBuildsUsecase::class);
        $this->app->bind(GetTotalBuildsInProgressUsecaseInterface::class, GetTotalBuildsInProgressUsecase::class);
        $this->app->bind(SearchTechnicalNotebookUsecaseInterface::class, SearchTechnicalNotebookUsecase::class);
        $this->app->bind(MunicipalityExtractorServiceInterface::class, MunicipalityExtractorService::class);
        $this->app->bind(BuildPanelWhatsappMessageAdapterInterface::class, BuildPanelWhatsappMessageAdapter::class);
        $this->app->bind(TechnicalNotebookSheetMapperInterface::class, TechnicalNotebookSheetMapper::class);
        $this->app->bind(ForceDistributionRepositoryInterface::class, ForceDistributionGoogleSheetRepository::class);
        $this->app->bind(ClaimsRepositoryInterface::class, ClaimsGoogleSheetRepository::class);
        $this->app->bind(WorksRepositoryInterface::class, WorksGoogleSheetRepository::class);
        $this->app->bind(TechnicalNotebookRepositoryInterface::class, TechnicalNotebookGoogleSheetRepository::class);
        $this->app->bind(GetTotalBuildsReadyForInaugurationAdapterInterface::class, GetTotalBuildsReadyForInaugurationAdapter::class);
        $this->app->bind(GetForceDistributionAdapterInterface::class, GetForceDistributionAdapter::class);
        $this->app->bind(GetBuildsByStatusAdapterInterface::class, GetBuildsByStatusAdapter::class);
        $this->app->bind(GetClaimsAdapterInterface::class, GetClaimsAdapter::class);
        $this->app->bind(GetWorksAdapterInterface::class, GetWorksAdapter::class);
        $this->app->bind(GetTotalClaimsAdapterInterface::class, GetTotalClaimsAdapter::class);
        $this->app->bind(GetTotalInauguratedBuildsAdapterInterface::class, GetTotalInauguratedBuildsAdapter::class);
        $this->app->bind(GetTotalBuildsInProgressAdapterInterface::class, GetTotalBuildsInProgressAdapter::class);
    }
}
