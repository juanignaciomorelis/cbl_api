<?php

use App\Http\Controllers\LimitationController;
use App\Http\Controllers\LimitationEpagosController;
use Illuminate\Support\Facades\Route;


Route::controller(LimitationController::class)->middleware(['auth'])->prefix('limitations')->group(function () {
    Route::post('/addTotalLimitations', 'addTotalLimitations');
    Route::post('/changePlanLimitAccess', 'changePlanLimitAccess');
    Route::post('inactivate/integrations', 'inactivateIntegrations');
    Route::post('inactivate/salesPoint', 'inactivateSalesPoint');
    Route::post('inactivate/concept', 'inactivateConcept');
    Route::post('inactivate/additionalUsers', 'inactivateAdditionalUsers');
    Route::post('inactivate/cuits', 'inactivateCuits');
    Route::post('inactivate/inventory', 'inactivateInventory');
    Route::post('defaultSalesCondition', 'defaultSalesCondition');
    Route::delete('concept/stock', 'deleteStocks');
});

Route::controller(LimitationController::class)->middleware(['auth'])->prefix('users')->group(function () {
    Route::get('/limitations', 'showLimitations');
    Route::post('/limitations/addUsage', 'addLimitationUsage');
    Route::post('/limitations/subUsage', 'subtractLimitationUsage');
});

Route::controller(LimitationEpagosController::class)->prefix('epagos')->group(function () {
    Route::post('/changePlanLimitAccess', 'changePlanLimitAccess');
});