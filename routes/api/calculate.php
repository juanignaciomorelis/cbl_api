<?php

use App\Http\Controllers\CalculateController;
use Illuminate\Support\Facades\Route;

Route::controller(CalculateController::class)->middleware(['auth'])->prefix('calculate')->group(function () {
    Route::post('finalprice', 'calcFinalPrice');
    Route::post('unitprice', 'calcUnitPrice');
    Route::post('roundprice', 'calcRoundPrice');
    Route::post('calcprice', 'calcprice');
});