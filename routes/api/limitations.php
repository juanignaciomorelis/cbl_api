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
});

Route::get('/users/limitations', [LimitationController::class, 'showLimitations'])->middleware(['auth']);
Route::post('/users/limitations/addUsage', [LimitationController::class, 'addLimitationUsage'])->middleware(['auth']);
Route::post('/users/limitations/subUsage', [LimitationController::class, 'subtractLimitationUsage'])->middleware(['auth']);
