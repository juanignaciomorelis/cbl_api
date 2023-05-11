<?php

use App\Http\Controllers\HeadingsController;
use Illuminate\Support\Facades\Route;

Route::apiResource('headings', HeadingsController::class)->middleware(['auth'])->only([
    'index',
]);