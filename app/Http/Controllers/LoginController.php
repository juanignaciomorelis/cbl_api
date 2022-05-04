<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
        //Ejemplo de obtención de value del request
        $email = $request->input("email");

        return response($email, 200);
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

}
