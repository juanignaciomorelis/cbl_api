<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ComboController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\ConceptsController;
use App\Http\Controllers\VariantController;
use App\Http\Controllers\StepController;
use App\Http\Controllers\BulkImportController;

Route::controller(ConceptsController::class)->middleware(['auth'])->prefix('concepts')->group(function () {
    Route::get('/filter', 'filter');
    Route::put('/change/{concept}/{type}', 'changeTypeConcept');
});

Route::apiResource('concepts', ConceptsController::class)->middleware(['auth'])->only([
    'destroy',
    'show',
]);

Route::controller(ProductController::class)->middleware(['auth'])->prefix('products')->group(function () {
    Route::post('', 'store');
    Route::put('/{concept}', 'update');
    Route::get('', 'index');
});

Route::controller(ComboController::class)->middleware(['auth'])->prefix('combos')->group(function () {
    Route::post('', 'store');
    Route::put('/{concept}', 'update');
    Route::get('', 'index');
});

Route::controller(ServiceController::class)->middleware(['auth'])->prefix('services')->group(function () {
    Route::post('', 'store');
    Route::put('/{concept}', 'update');
    Route::get('', 'index');
});

Route::apiResource('variants', VariantController::class)->middleware(['auth'])->only([
    'index',
    'show',
    'store',
    'update',
    'destroy',
]);

// Route::controller(VariantController::class)->middleware(['auth'])->prefix('variants')->group(function() {
//     Route::delete('','destroyAll');
// });

Route::controller(StepController::class)->middleware(['auth'])->prefix('step')->group(function() {
    Route::post('','validationSteps');
    Route::get('/{items?}', 'showChildConcepts');
    Route::put('', 'updateChildConcepts');
});