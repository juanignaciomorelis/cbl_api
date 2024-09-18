<?php

use App\Http\Controllers\LimitationsController;
use Illuminate\Support\Facades\Route;


Route::controller(LimitationsController::class)->middleware(['auth'])->prefix('attributes')->group(function () {
    //Route::post('/restore', 'restore');
    //Route::put('/activate/{attribute}', 'activateAttribute');
});