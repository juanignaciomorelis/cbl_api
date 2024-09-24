<?php

use App\Http\Controllers\LimitationController;
use Illuminate\Support\Facades\Route;


Route::controller(LimitationController::class)->middleware(['auth'])->prefix('limitations')->group(function () {
    Route::post('/masiveDelete', 'deleteIntegrations');
    Route::post('/addTotalLimitations', 'addTotalLimitations');
    Route::post('/changePlanLimitAccess', 'changePlanLimitAccess');
});
