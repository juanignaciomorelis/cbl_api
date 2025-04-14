<?php

use App\Http\Controllers\BulkImportController;
use App\Http\Controllers\BulkImportJobController;
use Illuminate\Support\Facades\Route;


Route::apiResource('bulkimport', BulkImportController::class)->middleware(['auth'])->only([
    'store',
    'index',
]);

Route::controller(BulkImportController::class)->middleware(['auth'])->prefix('bulkimport')->group(function() {
    Route::get('running','running');
    Route::get('view', 'view');
});

Route::controller(BulkImportJobController::class)->middleware(['auth'])->prefix('import')->group(function() {
    Route::post('createImport','createImport');
});