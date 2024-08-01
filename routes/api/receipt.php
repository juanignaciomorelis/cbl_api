<?php

use App\Http\Controllers\ReceiptController;
use Illuminate\Support\Facades\Route;

Route::apiResource('receipt',  ReceiptController::class)->middleware(['auth'])->only([
    'index',
    'show',
    'store',
    'update',
]);