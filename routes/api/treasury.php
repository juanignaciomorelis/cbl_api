<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\EntitiesController;

Route::apiResource('treasury/financialinstitutions', EntitiesController::class)->middleware(['auth'])->only([
    'index',
    'show',
    'store'
]);