<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SaleOrderController;

Route::apiResource('sale-orders', SaleOrderController::class)
    ->middleware(['auth'])
    ->only(['index', 'show',]);

Route::get('sale-orders/customers/{customerId}', [SaleOrderController::class, 'getByCustomerId'])
    ->middleware(['auth']);