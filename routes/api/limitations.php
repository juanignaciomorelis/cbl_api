<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\LimitationController;

Route::get('/users/limitations', [UserController::class, 'showLimitations'])->middleware(['auth']);
Route::post('/users/limitations/addUsage', [UserController::class, 'addLimitationUsage'])->middleware(['auth']);
Route::post('/users/limitations/subUsage', [UserController::class, 'subtractLimitationUsage'])->middleware(['auth']);

Route::post('/users/limitations/addTotalLimitations', [LimitationController::class, 'addTotalLimitations'])->middleware(['auth']);