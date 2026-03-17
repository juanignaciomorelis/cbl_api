<?php

use Illuminate\Support\Facades\Route;

Route::get('trainings', [\App\Http\Controllers\TrainingController::class, 'index']);
Route::get('trainings/next', [\App\Http\Controllers\TrainingController::class, 'next']);

