<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;
use App\Http\Services\JwtService;
use Egulias\EmailValidator\Warning\Warning;
use Mockery\Undefined;

class QualityAssuranceController extends Controller
{   
    public function delShowPopupKey(Request $request)
    {
        $jwt        = $this->jsonDecode($request);
        $redis      = Redis::connection($jwt->country);
        $keyName    = "POPUP_PLAN_EXPIRED_".$jwt->userId;

        $errors = [
            'undefined' => (object)[ 'Warning' => 'undefined key '.$keyName],
            'failed' => (object)['Warning'=>'Failed to delete key '.$keyName]
        ];

        $response = response()->json($errors['undefined'],400);

        if ($redis->get($keyName)) 
        {
            $redis->del($keyName);
            $response = response(null,200);

            if ($redis->get($keyName)) {
                $response = response()->json($errors['failed'],409);
            }
        }

        return $response;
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
