<?php

use App\Http\Controllers\BudgetController;
use App\Http\Controllers\PreviewPDFController;
use Illuminate\Support\Facades\Route;

Route::apiResource('budgets', BudgetController::class)->middleware(['auth'])->only([
    'index',
    'show',
    'destroy',
    'store',
    'update'
]);

Route::controller(BudgetController::class)->middleware(['auth'])->prefix('budgets')->group(function(){
    Route::post('/export','export');
    Route::post('/lastNumber','lastNumber');
});


Route::controller(PreviewPDFController::class)->middleware(['auth'])->prefix('budgets')->group(function(){
    Route::post('/preview/{id}','preview');
    Route::post('/preview','bodyPreview');
});
