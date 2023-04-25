<?php

use App\Http\Controllers\BanksController;
use Illuminate\Support\Facades\Route;

Route::apiResource('banks', BanksController::class)->middleware(['auth'])->only([
    'index',
]);