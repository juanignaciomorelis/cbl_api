<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SaleOrderController;

Route::apiResource('sale-orders', SaleOrderController::class)
    ->middleware(['auth'])
    ->only(['index', 'show',]);

Route::get('customers/{customerId}/sale-orders', [SaleOrderController::class, 'getByCustomerId'])
    ->middleware(['auth']);