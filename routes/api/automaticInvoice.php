<?php

use App\Http\Controllers\AutomaticInvoiceConfigController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->get('automaticInvoiceConfig', [AutomaticInvoiceConfigController::class, 'getConfig']);
Route::middleware(['auth'])->post('automaticInvoiceConfig', [AutomaticInvoiceConfigController::class, 'setConfig']);