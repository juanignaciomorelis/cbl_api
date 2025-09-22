<?php

use App\Http\Controllers\ClickHouseController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| ClickHouse API Routes
|--------------------------------------------------------------------------
|
| Aquí se definen las rutas para interactuar con ClickHouse.
| Estas rutas están protegidas por autenticación.
|
*/

Route::controller(ClickHouseController::class)
    ->middleware(['auth'])
    ->prefix('clickhouse')
    ->group(function() {
        
        // Test de conexión
        Route::get('/ping', 'ping');
        
        // Consulta de ejemplo básica
        Route::get('/example', 'example');
        
        // Consulta personalizada (POST para enviar queries complejas)
        Route::post('/query', 'query');
        
        // Información de bases de datos
        Route::get('/databases', 'databases');
        
        // Información de tablas
        Route::get('/tables', 'tables');
    });
