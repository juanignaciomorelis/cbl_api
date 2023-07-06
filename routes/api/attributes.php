<?php

use App\Http\Controllers\AttributeController;
use Illuminate\Support\Facades\Route;


Route::controller(AttributeController::class)->middleware(['auth'])->prefix('attributes')->group(function () {
    Route::post('', 'saveAttribute');
    Route::put('/{attribute}', 'update');
    Route::post('/restore', 'restore');
});