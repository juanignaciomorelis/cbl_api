<?php

use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('countries', [\App\Http\Controllers\LocationController::class, 'getCountries']);
    Route::get('provinces/{countryId}', [\App\Http\Controllers\LocationController::class, 'getProvinces']);
    Route::get('cities/{provinceId}', [\App\Http\Controllers\LocationController::class, 'getCities']);
});
