<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PersonController;

Route::apiResource('people', PersonController::class)->middleware(['auth'])->only([
    'index',
    'show',
    'store'
]);