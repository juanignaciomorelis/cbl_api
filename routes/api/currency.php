<?php

use App\Http\Controllers\CurrencyController;
use Illuminate\Support\Facades\Route;

Route::apiResource('currencies', CurrencyController::class)->middleware(['auth'])->only([
    'index',
]);

Route::controller(CurrencyController::class)->middleware(['auth'])->prefix('currency')->group(function() {
    Route::post('bicurrencyActivation','bicurrencyActivation');
    Route::get('bicurrencyActivationStatus','bicurrencyActivationStatus');
});