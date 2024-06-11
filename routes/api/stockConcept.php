<?php

use Illuminate\Support\Facades\Route;

Route::get("stock/{inventoryId}/{conceptId}", [\App\Http\Controllers\StockConceptController::class, 'getStock'])
    ->middleware(['auth']);