<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Services\CurrencyService;

class CurrencyController extends Controller
{
    public function __construct(public CurrencyService $currencyService){}
    
    public function index() {
        $currencies = $this->currencyService->getCurrencies();
        return response()->json($currencies, 200);
    }
}
