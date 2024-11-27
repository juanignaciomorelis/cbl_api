<?php

use App\Http\Controllers\ReceiptController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::middleware('testUserFeatureFlag')->group(function () {
        Route::post('receipt', [ReceiptController::class, 'store']);
        Route::put('receipt/{receipt}', [ReceiptController::class, 'update']);
        Route::post('receipt/export', [ReceiptController::class, 'export']);
        Route::post('receipt/{id}/export-pdf', [ReceiptController::class, 'exportToPdf']);
    });

    Route::apiResource('receipt',  ReceiptController::class)->only([
        'index',
        'show',
    ]);
});