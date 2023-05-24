<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;

Route::get('/users/auth', [UserController::class, 'showAuthenticated'])->middleware(['auth']);