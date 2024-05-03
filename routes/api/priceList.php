<?php

use App\Http\Controllers\PriceListController;
use Illuminate\Support\Facades\Route;

Route::apiResource('price-list',  PriceListController::class)->middleware(['auth'])->only([
    'index',
]);