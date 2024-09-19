<?php

use App\Http\Controllers\LimitationsController;
use Illuminate\Support\Facades\Route;


Route::controller(LimitationsController::class)->middleware(['auth'])->prefix('limitations')->group(function () {
    Route::post('/masiveDelete', 'deleteIntegrations');
    //Route::put('/activate/{attribute}', 'activateAttribute');
});