<?php

use App\Http\Controllers\IntegrationsController;
use Illuminate\Support\Facades\Route;

Route::apiResource('integration',  IntegrationsController::class)->middleware(['auth'])->only([
    'index',
]);