<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\EntitiesController;

/*
 * Ruteo del modulo de Tesoreria
 */

//Entidades ABM
Route::apiResource('treasury/financialinstitutions', EntitiesController::class)->middleware(['auth'])->only([
    'index',
    'show',
    'store',
    'update',
    'destroy'
]);