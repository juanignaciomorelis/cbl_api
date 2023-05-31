<?php

use App\Http\Controllers\HeadingsController;
use Illuminate\Support\Facades\Route;


Route::apiResource('headings', HeadingsController::class)->middleware(['auth'])->only([
    'index',    
]);


Route::controller(HeadingsController::class)->middleware(['auth'])->prefix('headings')->group(function()
{
    Route::get('/subheadings/{id}','subHeadings');
});
