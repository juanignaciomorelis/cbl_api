<?php

use App\Http\Controllers\ConceptsController;
use Illuminate\Support\Facades\Route;

Route::controller(ConceptsController::class)->middleware(['auth'])->prefix('concepts')->group(function() {
    Route::get('/', 'getConcepts');

});