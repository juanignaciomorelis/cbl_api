<?php

use App\Http\Controllers\AutomaticInvoiceConfigController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->get('automaticInvoiceConfig', [AutomaticInvoiceConfigController::class, 'getConfig']);