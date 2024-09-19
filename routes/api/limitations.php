<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LimitationController;

Route::post('/users/limitations/addTotalLimitations', [LimitationController::class, 'addTotalLimitations'])->middleware(['auth']);