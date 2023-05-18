<?php

namespace App\Http\Controllers;

use Firebase\JWT\JWT;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use App\Providers\Addons\Facades\JWTAuth;

class SleekPlanController extends Controller
{
    
    public function generateSso(Request $request){
        $secret = Config::get('sleekplan.secret', null);
        if(!$secret) return response()->json(["error" => [["code" => "SECRET_NOT_FOUND", "message" => "The secret key is not available."]]]);

        $userData = [
            'mail' 	=> JWTAuth::user()->Email,
            'id' 	=> JWTAuth::user()->IDUsuario,
        ];

        return JWT::encode($userData, $secret, 'HS256');
    }
}
