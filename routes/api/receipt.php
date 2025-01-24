<?php

use App\Http\Controllers\ReceiptController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::apiResource('receipt',  ReceiptController::class)->only([
        'index',
        'show',
    ]);

    Route::middleware('testUserFeatureFlag')->group(function () {
        Route::post('receipt', [ReceiptController::class, 'store']);
        Route::put('receipt/{receipt}', [ReceiptController::class, 'update']);
    });
});