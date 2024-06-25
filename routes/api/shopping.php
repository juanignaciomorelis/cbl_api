<?php

use Illuminate\Support\Facades\Route;

Route::apiResource('shopping', \App\Http\Controllers\ShoppingController::class)
    ->middleware(['auth'])
    ->only(['index', 'show']);