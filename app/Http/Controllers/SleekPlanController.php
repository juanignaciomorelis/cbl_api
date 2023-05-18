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

        $userData = [
            'mail' 	=> JWTAuth::user()->Email,
            'id' 	=> JWTAuth::user()->IDUsuario,
        ];

        return response()->json(["token" => JWT::encode($userData, $secret, 'HS256')]);
    }
}
