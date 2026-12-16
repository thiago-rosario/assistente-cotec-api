<?php

declare(strict_types=1);

namespace App\Financial\Infra\Providers;

use App\Financial\Application\Interfaces\Adapter\GetTotalInvestedAmountAdapterInterface;
use App\Financial\Application\Interfaces\Service\TotalInvestedAmountCalculatorServiceInterface;
use App\Financial\Application\Interfaces\Usecase\GetTotalInvestedAmountUsecaseInterface;
use App\Financial\Application\Usecase\GetTotalInvestedAmountUsecase;
use App\Financial\Domain\Repository\FinancialInstrumentRepositoryInterface;
use App\Financial\Domain\Service\TotalInvestedAmountCalculatorService;
use App\Financial\Infra\Adapter\GetTotalInvestedAmountAdapter;
use App\Financial\Infra\Repository\FinancialInstrumentGoogleSheetRepository;
use Illuminate\Support\ServiceProvider;

class FinancialServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(GetTotalInvestedAmountUsecaseInterface::class, GetTotalInvestedAmountUsecase::class);
        $this->app->bind(GetTotalInvestedAmountAdapterInterface::class, GetTotalInvestedAmountAdapter::class);
        $this->app->bind(TotalInvestedAmountCalculatorServiceInterface::class, TotalInvestedAmountCalculatorService::class);
        $this->app->bind(FinancialInstrumentRepositoryInterface::class, FinancialInstrumentGoogleSheetRepository::class);
    }
}
