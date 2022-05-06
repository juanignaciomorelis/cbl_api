<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Usuario;

class RegisterController extends Controller
{
    public function register(Request $request)
    {
        $validate = $this->validation($request);

        if($validate['status']===false) {
            unset($validate['status']);
            return response()->json($validate,400);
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
            return ['status'=> false,'code'=>'meet_us_by_empty_error','message'=> 'Meet us by field is required'];
        }

        if(is_null($request->input('country')))
        {
            return  ['status'=> false,'code'=>'country_empty_error','message'=> 'Country field is required'];
        }


        if(is_null($request->input('name')))
        {
             return ['status'=> false,'code'=>'name_empty_error','message'=> 'Name field is required'];
        }


        if(is_null($request->input('email')))
        {
             return ['status'=> false,'code'=>'email_empty_error','message'=> 'email field is required'];
        }


        if(is_null($request->input('password')))
        {
             return ['status'=> false,'code'=>'password_empty_error','message'=> 'Country field is required'];
        }

        
        if(is_null($request->input('phone')))
        {
             return ['status'=> false,'code'=>'phone_empty_error','message'=> 'Phone field is required'];
        }

        if(is_null($request->input('terms_accepted')))
        {
             return ['status'=> false,'code'=>'terms_accepted_empty_error','message'=> 'Terms Accepted field is required'];
        }

        return ['status'=>true];
    }


    public function mailRegistered(string $email)
    {
        return Usuario::where('Email', $email)->first() ? true : false;
    }
}
