<?php

use App\Http\Controllers\SalePointController;
use Illuminate\Support\Facades\Route;

Route::apiResource('sale-point',  SalePointController::class)->middleware(['auth'])->only([
    'index',
]);