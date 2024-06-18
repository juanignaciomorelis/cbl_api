<?php

\Illuminate\Support\Facades\Route::apiResource('remittances', \App\Http\Controllers\RemittanceController::class)
    ->middleware(['auth'])
    ->only(['index', 'show']);