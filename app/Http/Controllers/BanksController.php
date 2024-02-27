<?php

namespace App\Http\Controllers;

use App\Http\Resources\Entities\BankCollection;
use Illuminate\Http\Request;
use App\Http\Services\BankService;
use Illuminate\Support\Facades\Log; //log de errores

class BanksController extends Controller
{
    public function __construct(public BankService $bankService){}

    public function index(Request $request) : BankCollection{
        $banks = $this->bankService->getBanks($request->query->all());
        return new BankCollection($banks);
    }
}
