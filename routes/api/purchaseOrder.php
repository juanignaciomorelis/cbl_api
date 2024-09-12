<?php

use App\Http\Controllers\PurchaseOrderController;
use Illuminate\Support\Facades\Route;

Route::apiResource('purchase-order',  PurchaseOrderController::class)->middleware(['auth'])->only([
    'index'
]);