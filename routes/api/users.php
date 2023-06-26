<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;

Route::get('/users/config', [UserController::class, 'showAuthenticated'])->middleware(['auth']);