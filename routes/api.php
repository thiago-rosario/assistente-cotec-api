<?php

declare(strict_types=1);

use App\BuildPanel\Presentation\Http\Controllers\GetBuildsByStatusController;
use App\BuildPanel\Presentation\Http\Controllers\GetClaimsController;
use App\BuildPanel\Presentation\Http\Controllers\GetForceDistributionController;
use App\BuildPanel\Presentation\Http\Controllers\GetTotalBuildsInProgressController;
use App\BuildPanel\Presentation\Http\Controllers\GetTotalBuildsReadyForInaugurationController;
use App\BuildPanel\Presentation\Http\Controllers\GetTotalClaimsController;
use App\BuildPanel\Presentation\Http\Controllers\GetTotalInauguratedBuildsController;
use App\BuildPanel\Presentation\Http\Controllers\GetWorksController;
use App\Financial\Presentation\Http\Controllers\GetContractValuesComparisonController;
use App\Financial\Presentation\Http\Controllers\GetInvestmentsByStageController;
use App\Financial\Presentation\Http\Controllers\GetTotalAddendumAmountController;
use App\Financial\Presentation\Http\Controllers\GetTotalAmountToPayController;
use App\Financial\Presentation\Http\Controllers\GetTotalCurrentAmountController;
use App\Financial\Presentation\Http\Controllers\GetTotalInitialAmountController;
use App\Financial\Presentation\Http\Controllers\GetTotalInvestedAmountController;
use App\Http\Controllers\GoogleSheetController;
use App\Http\Controllers\SearchGoogleSheetController;
use App\Http\Controllers\WhatsappMessageController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware('throttle:120,1')->group(function (): void {

    Route::prefix('web/build-panel')
        ->name('web.build-panel.')
        ->group(function (): void {
            Route::get('/indicators/contract-values', GetContractValuesComparisonController::class)->name('indicators.contract-values');
            Route::get('/indicators/force-distribution', GetForceDistributionController::class)->name('indicators.force-distribution');
            Route::get('/indicators/builds-by-status', GetBuildsByStatusController::class)->name('indicators.builds-by-status');
            Route::get('/claims', GetClaimsController::class)->name('claims');
            Route::get('/works', GetWorksController::class)->name('works');
            Route::get('/overview/claims', GetTotalClaimsController::class)->name('overview.claims');
            Route::get('/total-builds-ready-for-inauguration', GetTotalBuildsReadyForInaugurationController::class)->name('total-builds-ready-for-inauguration');
            Route::get('/total-inaugurated-builds', GetTotalInauguratedBuildsController::class)->name('total-inaugurated-builds');
            Route::get('/total-builds-in-progress', GetTotalBuildsInProgressController::class)->name('total-builds-in-progress');
        });

    Route::prefix('web/financial')
        ->name('web.financial.')
        ->group(function (): void {
            Route::get('/total-invested-amount', GetTotalInvestedAmountController::class)->name('total-invested-amount');
            Route::get('/total-amount-to-pay', GetTotalAmountToPayController::class)->name('total-amount-to-pay');
            Route::get('/investments-by-stage', GetInvestmentsByStageController::class)->name('investments-by-stage');
            Route::get('/total-current-amount', GetTotalCurrentAmountController::class)->name('total-current-amount');
            Route::get('/total-initial-amount', GetTotalInitialAmountController::class)->name('financial.total-initial-amount');
            Route::get('/total-addendum-amount', GetTotalAddendumAmountController::class)->name('financial.total-addendum-amount');
        });

    Route::get('/google-sheet', GoogleSheetController::class);

    Route::get('/google-sheets/{sheetId}/search', SearchGoogleSheetController::class);

    Route::post('/whatsapp/messages', WhatsappMessageController::class);
});
