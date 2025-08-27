<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Services\CurrencyService;
use App\Http\Requests\CurrencyActivation;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Support\Facades\Log; //log de errores

class CurrencyController extends Controller
{
    public function __construct(public CurrencyService $currencyService){}

    public function index()
    {
        //Obtener monedas por usuario
        try{
            $currencies = $this->currencyService->getCurrencies();
            return response()->json($currencies, 200);
        } catch (Exception $ex) {
            Log::info('getCurrencies_code_error', $ex); //Guardar informacion en el LOG
            return response()->json(['code' => 'badrequest', 'message' => 'Bad Request.'], 400);
        }
    }

    public function bicurrencyActivation(CurrencyActivation $request)
    {
       //Activa la bimoneda
       return $this->currencyService->activeBicurrency(JWTAuth::id(), JWTAuth::country(), JWTAuth::emailJwt());
    }
    
    public function bicurrencyActivationStatus(CurrencyActivation $request)
    {
        return $this->currencyService->statusBicurrency(JWTAuth::id());
    }
}