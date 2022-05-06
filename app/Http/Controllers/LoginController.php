<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Usuario;
use App\Http\Services\JwtService;

class LoginController extends Controller
{

    /**
     * User login.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function login(Request $request)
    {   
        $email = $request->input('email');
        $password = $request->input("password");

        $user = Usuario::where('Email', $email)->where("Pwd", $password)->first();

        if (!$user) {
            $message = ['code'=>'login_credentials','message'=>'Incorrect email or password.'];
            return response()->json($message, 400);
        }

        $jwt = $this->mockJwtService()->generate($user);

        return response(json_encode(["jwt" => $jwt]), 200);
    }
    

    /**
     * Recovery user password.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function passwordRecovery(Request $request)
    {
        //Ejemplo de obtención de value del request
        $password = $request->input("password");

        return response($password, 200);
    }


    public function example()
    {
        $jwtService = new JwtService;
        var_dump("result:");
        var_dump($jwtService->generate(27));

        return json_encode("");
    }

    private function mockJwtService()
    {
        return new JwtService();
    }

}
