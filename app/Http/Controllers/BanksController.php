<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Services\BankService;
use Illuminate\Support\Facades\Log; //log de errores

class BanksController extends Controller
{
    public function __construct(public BankService $bankService){}

    public function index() {
        //Obtener todos los BancosBase activos
        try{
            $banks = $this->bankService->getBanks();
            return response()->json($banks, 200);
        } catch (Exception $ex) {
            Log::info('getBanks_code_error', $ex); //Guardar informacion en el LOG
            return response()->json(['code' => 'badrequest', 'message' => 'Bad Request.'], 400);
        }
    }
}
