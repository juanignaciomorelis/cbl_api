<?php

use App\Http\Controllers\IntegrationsController;
use Illuminate\Support\Facades\Route;

Route::controller(IntegrationsController::class)->middleware(['auth'])->prefix('integration')->group(function () {
    Route::get('/accounts', 'integrationAccounts');
    Route::get('/configuration/{id}', 'integrationConfiguration');
});