<?php

use App\Http\Controllers\ElasticMailController;
use Illuminate\Support\Facades\Route;

Route::controller(ElasticMailController::class)->middleware(['auth'])->prefix('elasticmail')->group(function(){
    Route::post('/send','sendMail');
    Route::get('/listfiles','listFilesMail');
});