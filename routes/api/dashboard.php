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
    });

// Rutas de Dashboard
Route::controller(DashboardController::class)
    ->middleware(['auth'])
    ->prefix('dashboard')
    ->group(function() {
        Route::get('/get_saving_banks', 'getSavingBanks');
        Route::get('/get_change_type', 'getChangeType');
        Route::put('/changeType', 'updateChangeType');
        Route::get('/get_notifications', 'getNotifications');
        Route::post('/readnotification', 'readNotification');
        Route::get('/expiredplannotifications', 'expiredPlanNotifications');
        Route::post('/closedpopup', 'closedPopUp');
        Route::get('/accountSetupProgress', 'getAccountSetupProgress');
        Route::get('/getPendingPaymentModal', 'getPendingPaymentModal');
    });