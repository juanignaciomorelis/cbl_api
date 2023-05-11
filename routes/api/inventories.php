<?php

use App\Http\Controllers\InventariesController;
use Illuminate\Support\Facades\Route;

Route::apiResource('inventories', InventariesController::class)->middleware(['auth'])->only([
    'index',
]);