<?php

declare(strict_types=1);

use App\BuildPanel\Presentation\Http\Controllers\GetTotalClaimsController;
use App\Http\Controllers\GoogleSheetController;
use App\Http\Controllers\SearchGoogleSheetController;
use App\Http\Controllers\WhatsappMessageController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware('throttle:120,1')->group(function (): void {

    Route::prefix('web/build-panel/overview')
        ->name('web.build-panel.overview.')
        ->group(function (): void {
            Route::get('/claims', GetTotalClaimsController::class)->name('claims');

        });

    Route::get('/google-sheet', GoogleSheetController::class);

    Route::get('/google-sheets/{sheetId}/search', SearchGoogleSheetController::class);

    Route::post('/whatsapp/messages', WhatsappMessageController::class);
});
