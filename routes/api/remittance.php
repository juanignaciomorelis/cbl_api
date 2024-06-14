<?php

\Illuminate\Support\Facades\Route::apiResource('remittance', \App\Http\Controllers\RemittanceController::class)
    ->middleware(['auth'])
    ->only(['index', 'show']);