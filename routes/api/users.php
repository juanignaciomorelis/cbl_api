<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;

Route::get('/users/config', [UserController::class, 'showAuthenticated'])->middleware(['auth']);
Route::get('/users/additionals', [UserController::class, 'showAdditionals'])->middleware(['auth']);
Route::post('/users/addChildUsers', [UserController::class, 'createChildUser'])->middleware(['auth']);
Route::put('/users/inactivateChildUser/{userId?}', [UserController::class, 'inactivateChildUser'])->middleware(['auth']);
Route::get('/users/viewAddins', [UserController::class, 'viewAddins'])->middleware(['auth']);
Route::get('/users/observations', [UserController::class, 'showObservations'])->middleware(['auth']);