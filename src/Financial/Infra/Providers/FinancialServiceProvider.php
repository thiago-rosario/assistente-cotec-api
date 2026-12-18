<?php

declare(strict_types=1);

namespace App\Financial\Infra\Providers;

use App\Financial\Application\Interfaces\Adapter\GetContractValuesComparisonAdapterInterface;
use App\Financial\Application\Interfaces\Adapter\GetInvestmentsByStageAdapterInterface;
use App\Financial\Application\Interfaces\Adapter\GetTotalAddendumAmountAdapterInterface;
use App\Financial\Application\Interfaces\Adapter\GetTotalAmountToPayAdapterInterface;
use App\Financial\Application\Interfaces\Adapter\GetTotalCurrentAmountAdapterInterface;
use App\Financial\Application\Interfaces\Adapter\GetTotalInitialAmountAdapterInterface;
use App\Financial\Application\Interfaces\Adapter\GetTotalInvestedAmountAdapterInterface;
use App\Financial\Application\Interfaces\Service\TotalInitialAmountCalculatorServiceInterface;
use App\Financial\Application\Interfaces\Service\TotalInvestedAmountCalculatorServiceInterface;
use App\Financial\Application\Interfaces\Usecase\GetContractValuesComparisonUsecaseInterface;
use App\Financial\Application\Interfaces\Usecase\GetInvestmentsByStageUsecaseInterface;
use App\Financial\Application\Interfaces\Usecase\GetTotalAddendumAmountUsecaseInterface;
use App\Financial\Application\Interfaces\Usecase\GetTotalAmountToPayUsecaseInterface;
use App\Financial\Application\Interfaces\Usecase\GetTotalCurrentAmountUsecaseInterface;
use App\Financial\Application\Interfaces\Usecase\GetTotalInitialAmountUsecaseInterface;
use App\Financial\Application\Interfaces\Usecase\GetTotalInvestedAmountUsecaseInterface;
use App\Financial\Application\Usecase\GetContractValuesComparisonUsecase;
use App\Financial\Application\Usecase\GetInvestmentsByStageUsecase;
use App\Financial\Application\Usecase\GetTotalAddendumAmountUsecase;
use App\Financial\Application\Usecase\GetTotalAmountToPayUsecase;
use App\Financial\Application\Usecase\GetTotalCurrentAmountUsecase;
use App\Financial\Application\Usecase\GetTotalInitialAmountUsecase;
use App\Financial\Application\Usecase\GetTotalInvestedAmountUsecase;
use App\Financial\Domain\Repository\FinancialInstrumentRepositoryInterface;
use App\Financial\Domain\Service\TotalInitialAmountCalculatorService;
use App\Financial\Domain\Service\TotalInvestedAmountCalculatorService;
use App\Financial\Infra\Adapter\GetContractValuesComparisonAdapter;
use App\Financial\Infra\Adapter\GetInvestmentsByStageAdapter;
use App\Financial\Infra\Adapter\GetTotalAddendumAmountAdapter;
use App\Financial\Infra\Adapter\GetTotalAmountToPayAdapter;
use App\Financial\Infra\Adapter\GetTotalCurrentAmountAdapter;
use App\Financial\Infra\Adapter\GetTotalInitialAmountAdapter;
use App\Financial\Infra\Adapter\GetTotalInvestedAmountAdapter;
use App\Financial\Infra\Repository\FinancialInstrumentGoogleSheetRepository;
use Illuminate\Support\ServiceProvider;

class FinancialServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(GetContractValuesComparisonUsecaseInterface::class, GetContractValuesComparisonUsecase::class);
        $this->app->bind(GetTotalAddendumAmountUsecaseInterface::class, GetTotalAddendumAmountUsecase::class);
        $this->app->bind(GetTotalInitialAmountUsecaseInterface::class, GetTotalInitialAmountUsecase::class);
        $this->app->bind(GetTotalInvestedAmountUsecaseInterface::class, GetTotalInvestedAmountUsecase::class);
        $this->app->bind(GetTotalAmountToPayUsecaseInterface::class, GetTotalAmountToPayUsecase::class);
        $this->app->bind(GetInvestmentsByStageUsecaseInterface::class, GetInvestmentsByStageUsecase::class);
        $this->app->bind(GetTotalCurrentAmountUsecaseInterface::class, GetTotalCurrentAmountUsecase::class);
        $this->app->bind(GetContractValuesComparisonAdapterInterface::class, GetContractValuesComparisonAdapter::class);
        $this->app->bind(GetTotalAddendumAmountAdapterInterface::class, GetTotalAddendumAmountAdapter::class);
        $this->app->bind(GetTotalInitialAmountAdapterInterface::class, GetTotalInitialAmountAdapter::class);
        $this->app->bind(GetTotalInvestedAmountAdapterInterface::class, GetTotalInvestedAmountAdapter::class);
        $this->app->bind(GetTotalAmountToPayAdapterInterface::class, GetTotalAmountToPayAdapter::class);
        $this->app->bind(GetInvestmentsByStageAdapterInterface::class, GetInvestmentsByStageAdapter::class);
        $this->app->bind(GetTotalCurrentAmountAdapterInterface::class, GetTotalCurrentAmountAdapter::class);
        $this->app->bind(TotalInitialAmountCalculatorServiceInterface::class, TotalInitialAmountCalculatorService::class);
        $this->app->bind(TotalInvestedAmountCalculatorServiceInterface::class, TotalInvestedAmountCalculatorService::class);
        $this->app->bind(FinancialInstrumentRepositoryInterface::class, FinancialInstrumentGoogleSheetRepository::class);
    }
}
