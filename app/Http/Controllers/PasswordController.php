<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Usuario;
use App\Repositories\Redis\RecoveryPasswordRedis;
use App\Http\Services\RecoveryPasswordService;

class PasswordController extends Controller
{
    /**
     * Send an email with an url
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function sendPasswordRecoveryEmail(Request $request)
    {
        $email   = $request->input("email");
        $country = $request->input("country") == 'ar' ? 'sqlsrv' : $request->input('country');
        
        $user = Usuario::on($country)->where('Email', $email)->first();

        //Exista o no exista el usuario, respondemos con 200.
        if(!$user)
        {
            return response()->json([], 200);
        }
        
        $secret  = $this->generateSecret($user->IDUsuario);

        $redis_recovery_pw = new RecoveryPasswordRedis($user->IDUsuario, $user->Pais, $secret);
        $redis_recovery_pw->saveSecret();

        $url_recovery = $this->getRecoveryUrl($user->IDUsuario, $user->Email, $secret);

        $this->mockRecoveryPasswordService($email, $url_recovery, $user);
        
        return response()->json([], 200);
    }


    public function setNewPassword(Request $request)
    {
        $validate = $this->validateRequest($request);

        if(!$validate['status'])
        {
            return response()->json(['status' => 'success', 'code' => 'missing_fields', 'message' => $validate['message']], 400);
        }

        $redis_recovery_pw = new RecoveryPasswordRedis($request->input('user_id'), $request->input('country'), $request->input('secret'));

        $verify_secret = $redis_recovery_pw->verifySecret();

        if(!$verify_secret) 
        {
            return response()->json(['status' => 'success', 'code' => 'secret_invalid', 'message' => 'Invalid secret for user: ' . $request->input('user_id')], 400);
        }

        $country = ($request->input('country') == 'ar' ? 'sqlsrv' : $request->input('country'));

        $user = Usuario::on($country)->where('IDUsuario', $request->input('user_id'))->first();

        if(!$user)
        {
            return response()->json(['status' => 'error', 'code' => 'user_invalid', 'message' => 'Non existent user: ' . $request->input('user_id')], 400);

        }

        $user->update(['Pwd' => $request->input('password')]);
        $redis_recovery_pw->deleteSecret();

        return response()->json(['status' => 'success', 'code' => 'password_changed', 'message' => 'Password has been changed'], 200);
    }


    public function checkSecret(request $request)
    {
        if(
            is_null($request->input('user_id')) ||
            is_null($request->input('secret')) ||
            is_null($request->input('country'))
        ) {
            return response()->json(['status' => 'error', 'code' => 'missing_fields', 'message' => 'One or more fields are missing (user_id, secret, country)'], 400);
        }

        $user_id = $request->input('user_id');
        $secret  = $request->input('secret');
        $country = $request->input('country');

        $recovery_password_redis = new RecoveryPasswordRedis($user_id, $country, $secret);
        $verify = $recovery_password_redis->verifySecret();

        if(!$verify) {
            return response()->json(['status' => 'error', 'code' => 'secret_invalid', 'message' => 'Invalid secret for user: ' . $user_id], 400);
        }

        return response()->json(['status' => 'success', 'code' => 'secret_valid', 'message' => 'Valid secret for user: ' . $user_id], 200);
    }


    private function validateRequest(Request $request)
    {
        if(is_null($request->input('user_id')))
        {
            return ['status' => false, 'message' => 'Field user_id is missing'];
        }

        if(is_null($request->input('email')))
        {
            return ['status' => false, 'message' => 'Field email is missing'];
        }

        if(is_null($request->input('country')))
        {
            return ['status' => false, 'message' => 'Field country is missing'];
        }

        if(is_null($request->input('secret')))
        {
            return ['status' => false, 'message' => 'Field secret is missing'];
        }

        if(is_null($request->input('password')))
        {
            return ['status' => false, 'message' => 'Field password is missing']; 
        } else {
            $regex = '/^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[a-zA-Z]).{8,100}$/';
            if(!preg_match($regex, $request->input('password'))) {
                return ['status'=> false,'message'=> 'The password must contain at least 8 characters. At least one number. At least an upper letter. At least lower letter'];
            }
        }

        return ['status' => true, 'field' => null];
    }


    private function getRecoveryUrl(int $user_id, string $email, string $secret)
    {
        return $_ENV['APP_URL'] . 'changepass?user_id=' . $user_id . '&email=' . urlencode($email) . '&secret='.$secret;
    }


    private function generateSecret(int $user_id)
    {
        $secret  = $user_id . (new \DateTime())->getTimestamp();
        $secret_hash = hash('sha256', $secret);

        return $secret_hash;
    }


    private function mockRecoveryPasswordService(string $email, string $recovery_url, Usuario $user)
    {
        $recovery_service = new RecoveryPasswordService;
        $recovery_service->sendRecoveryPasswordEmail($email, $recovery_url, $user);
    }

}
