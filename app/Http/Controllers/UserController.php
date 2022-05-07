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
        $db_country = (strtolower($this->pais) == 'ar') ? 'sqlsrv' : 'sqlsrv'; //TODO validar con los paises existentes

        //obtener pais del usuario
        $user = Usuario::on(self::COUNTRY_CODE[$jwt_decode->country])->where('IDUsuario', $jwt_decode->userId)->first();

        return $user->update([
            'Email' => $request->email
        ]);
    }


     private function mockJwtService()
    {
        return new JwtService();
    }
    
}
