<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LabelsController;

Route::controller(LabelsController::class)->middleware(['auth'])->prefix('labels')->group(function()
{
    //Route::post('','label');
    Route::post('','create');
    Route::get('config','getUserLabelConfig');
});