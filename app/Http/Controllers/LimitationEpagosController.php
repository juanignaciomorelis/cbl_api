<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Http\Requests\PlanLimitAccessRequest;
use App\Http\Services\LimitationService;

class LimitationEpagosController extends Controller
{
    public function changePlanLimitAccess(PlanLimitAccessRequest $request) {
        return (new LimitationService($request->userId, $request->country, $request->planId, true))->changePlanLimitations(
            $request->nextPlan,
            $request->restartTotals ?: false,
            $request->parentId
        );
    }
}