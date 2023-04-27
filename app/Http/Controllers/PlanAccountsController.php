<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Services\PlanAccountService;
use App\Http\Resources\Collection\PlanAccountCollection;

class PlanAccountsController extends Controller
{

    public function __construct(public PlanAccountService $planAccount){}

    public function index(Request $request, $type){
        $response = $this->planAccount->getPlanAccountByType($request->query->all(), $type);
        return new PlanAccountCollection($response);
    }
}
