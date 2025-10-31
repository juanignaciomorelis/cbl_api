<?php

use App\Http\Controllers\ClickHouseController;
use Illuminate\Support\Facades\Route;

// Rutas de ClickHouse Dashboard
Route::controller(ClickHouseController::class)
    ->middleware(['auth'])
    ->prefix('clickhouse/dashboard')
    ->group(function() {
        // Ventas - autorización manejada en SalesRequest
        Route::get('/sales', 'getSales');
        
        // Facturas pendientes - autorización manejada en PendingBillsRequest
        Route::get('/pendingBills', 'pendingBills');
        
        // Comparación ventas vs compras - autorización manejada en SalesVsBuysRequest
        Route::get('/salesVsBuys', 'salesVsBuys');
        
        // Ranking de clientes - autorización manejada en CustomersRankingRequest
        Route::get('/customersRanking', 'customersRanking');
        
        // Pagos pendientes - autorización manejada en PendingPaymentsRequest
        Route::get('/pendingPayments', 'pendingPayments');
        
        // Posición de IVA - autorización manejada en VatPositionRequest
        Route::get('/vatPosition', 'vatPosition');
        
        // Unidades vendidas - autorización manejada en UnitsSoldRequest
        Route::get('/unitsSold', 'unitsSold');
        
        // Última actualización - autorización manejada en LastUpdateRequest
        Route::get('/lastUpdate', 'lastDashboardUpdate');
        
        // Ventas por canal - autorización manejada en SalesByChannelRequest
        Route::get('/salesByChannel', 'salesByChannel');
        
        // Stock mínimo - autorización manejada en MinimumStockRequest
        Route::get('/minimumStock', 'minimumStock');
    });