<?php

use App\Http\Controllers\ConceptsController;
use Illuminate\Support\Facades\Route;

Route::apiResource('concepts', ConceptsController::class)->middleware(['auth'])->only([
    'index',
    'destroy',
    'store',
    'show',
    'update',
]);