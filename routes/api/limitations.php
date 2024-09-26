<?php

use App\Http\Controllers\LimitationController;
use Illuminate\Support\Facades\Route;


Route::controller(LimitationController::class)->middleware(['auth'])->prefix('limitations')->group(function () {
    Route::post('/masiveDelete', 'deleteIntegrations');
    Route::post('/addTotalLimitations', 'addTotalLimitations');
    Route::post('/changePlanLimitAccess', 'changePlanLimitAccess');
    Route::post('/inactivateSalesPoint', 'inactivateSalesPoint');
    Route::post('/deleteConcept', 'masiveInactivateConcept');
    Route::post('/deleteAdditionalUsers', 'deleteAdditionalUsers');
    Route::post('/inactivateCuits', 'inactivateCuits');
});

Route::controller(LimitationController::class)->middleware(['auth'])->prefix('users')->group(function () {
    Route::get('/limitations', 'showLimitations');
    Route::post('/limitations/addUsage', 'addLimitationUsage');
    Route::post('/limitations/subUsage', 'subtractLimitationUsage');
});