<?php

namespace App\Http\Controllers;

use App\Exceptions\ContabiliumException;
use Firebase\JWT\JWT;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use App\Providers\Addons\Facades\JWTAuth;

class SleekPlanController extends Controller
{
    
    public function generateSso(Request $request){
        $secret = Config::get('sleekplan.secret', null);
        if(!$secret) throw new ContabiliumException('SECRET_NOT_FOUND');
        $user = JWTAuth::user();
        
        $userData = [
            'mail' 	=> $user->Email,
            'id' 	=> $user->IDUsuario,
            'name' => str_replace(" ", "", $user->RazonSocial),
            'meta' => [
                'companyName' => $user->RazonSocial,
			    'plan' => JWTAuth::decode()->plan_name,
			    'pais' => config("countries.name")[JWTAuth::decode()->country],
			    'usuarioadicional' => JWTAuth::isAditional(),
			    'padre' => JWTAuth::decode()->parent_id,
            ]
        ];

        dd($userData);
        return response()->json(["token" => JWT::encode($userData, $secret, 'HS256')]);
    }
}
