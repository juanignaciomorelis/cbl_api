<?php

use App\Http\Controllers\AttributeController;
use Illuminate\Support\Facades\Route;

Route::apiResource('attributes', AttributeController::class)->middleware(['auth'])->only([
    'index',
    'show',
    'store',
    'update',
    'destroy',
]);

Route::controller(AttributeController::class)->middleware(['auth'])->prefix('attributes')->group(function () {
    Route::post('/restore', 'restore');
    Route::put('/activate/{attribute}', 'activateAttribute');
});