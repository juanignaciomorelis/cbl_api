<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Usuario;

class RegisterController extends Controller
{
    public function register(Request $request)
    {
        $validate = $this->validation($request);

        if($validate !== true) {
            return response()->json($validate[1], $validate[2]);
        }

        if($this->mailRegistered($request->input('email')))
        {
            return response()->json('An account with that email, already exists.', 400);
        }

        Usuario::create([
            'Pais'        => $request->input('country'),
            'RazonSocial' => $request->input('name'),
            'Email'       => $request->input('email'),
            'Pwd'         => $request->input('password'),
            'Telefono'    => $request->input('phone'),
            'InfoComoNosConociste' => $request->input('meet_us_by'),
            'CodigoPromo' => $request->input('promotion_code'),
            'AceptaTerminos' => $request->input('terms_accepted')
        ]);
    }


    public function validation(Request $request)
    {
        if(is_null($request->input('meet_us_by')))
        {
             return [false, 'required: ¿How did you meet us?', 400];
        }

        if(is_null($request->input('country')))
        {
             return [false, 'required: Country', 400];
        }


        if(is_null($request->input('name')))
        {
             return [false, 'required: name', 400];
        }


        if(is_null($request->input('email')))
        {
             return [false, 'required: email', 400];
        }


        if(is_null($request->input('password')))
        {
             return [false, 'required: password', 400];
        }

        
        if(is_null($request->input('phone')))
        {
             return [false, 'required: phone', 400];
        }


        if(is_null($request->input('promotion_code')))
        {
             return [false, 'required: promotion_code', 400];
        }


        if(is_null($request->input('terms_accepted')))
        {
             return [false, 'required: terms_accepted', 400];
        }

        return true;
    }


    public function mailRegistered(string $email)
    {
        return Usuario::where('Email', $email)->first() ? true : false;
    }
}
