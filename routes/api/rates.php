<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RatesController;

Route::apiResource('rates', RatesController::class)->middleware(['auth'])->only([
    'index',
    'show',
    'store',
    'update',
    'destroy'
]);