<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;

Route::get('/users/config', [UserController::class, 'showAuthenticated'])->middleware(['auth']);
Route::get('/users/additionals', [UserController::class, 'showAdditionals'])->middleware(['auth']);
Route::post('/users/addChildUsers', [UserController::class, 'createChildUser'])->middleware(['auth']);
Route::put('/users/desactivateChildUser/{userId}', [UserController::class, 'desactivateChildUser'])->middleware(['auth']);
Route::get('/users/observations', [UserController::class, 'showObservations'])->middleware(['auth']);