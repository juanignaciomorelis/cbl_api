<?php

use App\Http\Controllers\SaleConditionController;
use Illuminate\Support\Facades\Route;

Route::apiResource('sale-condition',  SaleConditionController::class)->middleware(['auth'])->only([
    'index',
]);