<?php

use App\Http\Controllers\ClickHouseController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

// Rutas de ClickHouse Dashboard
Route::controller(ClickHouseController::class)
    ->middleware(['auth'])
    ->prefix('/dashboard')
    ->group(function() {
        Route::get('/sales', 'getSales');
        Route::get('/pendingBills', 'pendingBills');
        Route::get('/salesVsBuys', 'salesVsBuys');
        Route::get('/customersRanking', 'customersRanking');
        Route::get('/pendingPayments', 'pendingPayments');
        Route::get('/vatPosition', 'vatPosition');
        Route::get('/unitsSold', 'unitsSold');
        Route::get('/lastUpdate', 'lastDashboardUpdate');
        Route::get('/salesByChannel', 'salesByChannel');
        Route::get('/minimumStock', 'minimumStock');
    });

// Rutas de Dashboard (DashboardController)
Route::controller(DashboardController::class)
    ->middleware(['auth'])
    ->prefix('/dashboard')
    ->group(function() {
        Route::get('/configuration', 'getConfiguration');
        Route::post('/configuration', 'saveConfiguration');
        Route::get('/salesChannelFilter', 'getSalesChannelFilter');
        Route::get('/accountSetupProgress', 'getAccountSetupProgress');
        Route::get('/getPendingPaymentModal', 'getPendingPaymentModal');
        Route::get('/getAdditionalUserConfiguration', 'getAdditionalUserConfiguration');
        Route::post('/saveAdditionalUserConfiguration', 'saveAdditionalUserConfiguration');
    });
