<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ZendeskController;

Route::get('/zendesk/key', [ZendeskController::class, 'createKey'])->middleware(['auth']);