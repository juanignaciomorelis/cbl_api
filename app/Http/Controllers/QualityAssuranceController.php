<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Validator;
use App\Models\PlanesPagos;
use App\Http\Services\JwtService;
use App\Repositories\Mssql\PlanesPagosRepository;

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


    public function updatePlanExpiration(Request $request)
    {
        $validator = Validator::make($request->all(), ['days' => 'required|numeric|min:0'],
            [
                'days.required' => 'The parameter is required',
                'days.min' => 'The minimum value is 0'        
            ]
        );

        if ($validator->fails()) {
            return response()->json(['days' => $validator->errors()->first()],400);
        }

        $jwt        = $this->jsonDecode($request);
        $plan       = new PlanesPagosRepository($jwt->userId, $jwt->country);
        $userPlan   = $jwt->parent_id ? $jwt->parent_id : $jwt->userId;
        
        $response   = response(null,400);

        if ($plan->getCurrentPlan($userPlan) && $plan->getCurrentPlan($userPlan)->IDPlanesPagos)
        {
            $idPlan     = $plan->getCurrentPlan($userPlan)->IDPlanesPagos;
            $days       = $request->input('days');
            $days       = (string)$days;
            $interval   = new \DateInterval('P'.$days.'D');
            $date       = new \DateTime('now');
            $date->sub($interval);

            PlanesPagos::on($jwt->country)->with('plan')
                ->where([['IDUsuario', $userPlan],['IDPlanesPagos', $idPlan]])
                ->update(['FechaFinPlan' => $date]);
            
            $response = response()->json(['updateFechaFinPlan' => $plan->getCurrentPlan($userPlan)->FechaFinPlan],200);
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
