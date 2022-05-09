<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Services\JwtService;
use App\Models\Usuario;

class UserController extends Controller
{
    const COUNTRY_CODE = [
        'Argentina' => 'ar',
        'Uruguay'   => 'uy',
        'Chile'     => 'cl'
    ];


    public function changePassword()
    {

    }


    /*
        $user_id se saca por el jwt
    */
    public function modifyEmail(Request $request)
    {
        $jwt_service = $this->mockJwtService();
        $jwt_decode  = $jwt_service->decode($request->header('Authorization'));

        $db_country = (strtolower($jwt_decode->country) == 'ar') ? 'sqlsrv' : 'sqlsrv'; //TODO validar con los paises

        try {
            $user = Usuario::on($db_country)->where('IDUsuario', $jwt_decode->userId)->first();
            $user->update([  'Email' => $request->email ]);

            return response()->json([], 200);
        } catch (\Exception $e) {
            return response()->json(['code'=>'email_modify_fails','message'=>'Error modifying email: ' . $e], 400);
        }        
    }


     private function mockJwtService()
    {
        return new JwtService();
    }
    
}
