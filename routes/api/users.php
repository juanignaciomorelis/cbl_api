<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;

Route::get('/users/config', [UserController::class, 'showAuthenticated'])->middleware(['auth']);
Route::get('/users/additionals', [UserController::class, 'showAdditionals'])->middleware(['auth']);
Route::get('/users/observations', [UserController::class, 'showObservations'])->middleware(['auth']);
Route::get('/users/limitations', [UserController::class, 'showLimitations'])->middleware(['auth']);

Route::post('/users/limitations/addUsage', [UserController::class, 'addLimitationUsage'])->middleware(['auth']);
Route::post('/users/limitations/subUsage', [UserController::class, 'subtractLimitationUsage'])->middleware(['auth']);