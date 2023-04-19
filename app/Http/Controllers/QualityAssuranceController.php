<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;
use App\Http\Services\JwtService;
use App\Repositories\Redis\expirationPlanPopUp;

class QualityAssuranceController extends Controller
{   
    public function Test()
    {
        return response('anda',200);
    }


    public function delShowPopupKey(Request $request)
    {
        $jwt = $this->jsonDecode($request);
        $showPopup = new expirationPlanPopUp($jwt->country, $jwt->userId);

        return $showPopup->getTtlByUserId();
    }


    private function jsonDecode(Request $request)
    {
        return $this->mockJwtService()->decode($request->header('Authorization'));
    }


    private function mockJwtService()
    {
        return new JwtService();
    }
   
}
