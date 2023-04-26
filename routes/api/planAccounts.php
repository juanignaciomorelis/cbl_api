<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PlanAccountsController;

Route::prefix('/plans')->middleware(['auth'])->controller(PlanAccountsController::class)->group(function(){
    Route::get('/{type}', 'index');
});
   