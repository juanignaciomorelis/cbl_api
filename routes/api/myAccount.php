<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MyAccountController;

Route::controller(MyAccountController::class)->middleware(['auth'])->prefix('myAccount')->group(function() {
    Route::get('/reports', 'getReportsConfig');
    Route::post('/reports', 'updateReportsConfig');
}); 