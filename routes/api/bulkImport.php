<?php

use App\Http\Controllers\BulkImportController;
use App\Http\Controllers\BulkImportJobController;
use Illuminate\Support\Facades\Route;


Route::apiResource('bulkimport', BulkImportController::class)->middleware(['auth'])->only([
    'store',    
]);

Route::controller(BulkImportJobController::class)->middleware(['auth'])->prefix('import')->group(function() {
    Route::post('','createImport');
});