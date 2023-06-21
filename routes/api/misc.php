<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SleekPlanController;

Route::controller(SleekPlanController::class)->middleware(['auth'])->prefix('sleekplan')->group(function() {
    Route::get('/sso', 'generateSso');
});