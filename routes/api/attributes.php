<?php

use App\Http\Controllers\AttributeController;
use Illuminate\Support\Facades\Route;


Route::controller(AttributeController::class)->middleware(['auth'])->prefix('attributes')->group(function () {
    Route::post('', 'saveAttribute');
    Route::get('/{attribute}', 'getById');
    Route::get('', 'get');
    Route::delete('/{attribute}', 'delete');
    Route::put('/{attribute}', 'update');
    Route::post('/restore', 'restore');
    Route::put('/activate/{attribute}', 'activateAttribute');
});