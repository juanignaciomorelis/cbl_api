<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ExportPdfController;


Route::controller(ExportPdfController::class)->middleware(['auth'])->prefix('exportpdf')->group(function(){
    Route::post('/{id?}','export');
});