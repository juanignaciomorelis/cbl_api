<?php

use App\Http\Controllers\BulkImportController;
use Illuminate\Support\Facades\Route;


Route::apiResource('bulkimport', BulkImportController::class)->middleware(['auth'])->only([
    'store',    
]);