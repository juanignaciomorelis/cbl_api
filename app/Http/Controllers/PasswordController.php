<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Usuario;
use App\Repositories\Redis\RecoveryPasswordRedis;
use App\Http\Services\RecoveryPasswordService;
use App\Http\Services\UserService;
use App\Http\Services\UsuarioAdicionalService;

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
        if(is_null($request->input("email")))
        {
            return response()->json(['code' => 'parameter_missing', 'message' => '\'email\' parameter is missing.'], 200);
        } else {
            if(!filter_var($request->email, FILTER_VALIDATE_EMAIL))
            {
                return response()->json(['code'=>'email_format','message'=>'Invalid email format.'], 400);
            }
        }

        if(!in_array($request->input('country'), config('app.countries'))) {
            return response()->json(['code'=>'country_invalid','message'=>'Invalid country.'], 400);
        }

        $email   = $request->input("email");
        $user_service = new UserService;

        $user = $user_service->getUserByEmail($email, $request->input('country'));

        if(!$user)
        {
            return response()->json([], 200);
        }
        
        $userId = isset($user->IDUsuarioAdicional) ? $user->IDUsuarioAdicional : $user->IDUsuario;

        $secret  = $this->generateSecret($userId);

        $redis_recovery_pw = new RecoveryPasswordRedis($userId, $request->input('country'), $secret);
        $redis_recovery_pw->saveSecret();

        $url_recovery = $this->getRecoveryUrl($userId, $request->input('country'), $user->Email, $secret);

        $this->mockRecoveryPasswordService($email, $url_recovery, $user);
        
        return response()->json([], 200);
    }


    public function setNewPassword(Request $request)
    {
        $validate = $this->validateRequest($request);

        if(!isset($validate['code']))
        {
            $redis_recovery_pw = new RecoveryPasswordRedis($request->input('user_id'), $request->input('country'), $request->input('secret'));

            $verify_secret = $redis_recovery_pw->verifySecret();
    
            if($verify_secret) 
            {
                $user_service = new UserService;
                $userView = $user_service->getUserView($request->country, $request->email);

                if($userView)
                {
                    $user = null;
                    
                    if($userView->IDUsuarioAdicional != 0) 
                    {
                        $usuarioAdicional_service = new UsuarioAdicionalService($request->country);
                        $user = $usuarioAdicional_service->getById($userView->IDUsuarioAdicional);
                        
                    } else {
                        $user = $user_service->getUserById($request->country, $userView->IDUsuario, false);
                        unset($user->Pais);
                    }

                    if ((string)$user->Pwd !== (string)$request->input('password')) {
                        //Los usuarios adicionales no tienen campo Pais, por lo tanto lo saco para que el update no falle.
                        
                        $user->update(['Pwd' => $request->password, 'CantIntentos' => 0, 'EstaBloqueado' => 0]);
                        
                        $redis_recovery_pw->deleteSecret();
            
                        $body = ['code' => 'password_changed', 'message' => 'Password has been changed'];
                        $http_code = 200;
                        
                    } else {
                        $body = ['code' => 'password_politic', 'message' => 'The password must be different from the old one'];
                        $http_code = 400;
                    }
                    
                } else {
                    $body = ['code' => 'user_invalid', 'message' => 'Non existent user: ' . $request->input('user_id')];
                    $http_code = 400;
                }
        
            } else {
                $body = ['code' => 'secret_invalid', 'message' => 'Invalid secret for user: ' . $request->input('user_id')];
                $http_code = 400;
            }
        } else {
            $body = $validate;
            $http_code = 400;
        }

        return response()->json($body, $http_code);
    }


    public function checkSecret(request $request)
    {
        if(
            is_null($request->input('user_id')) ||
            is_null($request->input('secret')) ||
            is_null($request->input('country'))
        ) {
            return response()->json(['code' => 'missing_fields', 'message' => 'One or more fields are missing (user_id, secret, country)'], 400);
        }

        $country = $request->input('country');
        if(!in_array($request->input('country'), config('app.countries'))) {
            return ['code' => 'country_invalid', 'message' => 'Invalid country.'];
        }

        $user_id = $request->input('user_id');
        $secret  = $request->input('secret');
        
        $recovery_password_redis = new RecoveryPasswordRedis($user_id, $country, $secret);
        $verify = $recovery_password_redis->verifySecret();

        if(!$verify) {
            return response()->json(['code' => 'secret_invalid', 'message' => 'Invalid secret for user: ' . $user_id], 400);
        }

        return response()->json(['code' => 'secret_valid', 'message' => 'Valid secret for user: ' . $user_id], 200);
    }

    /**
     * Development environment endpoint allow to get secret by user id
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function getSecret(Request $request)
    {
        if ($_ENV['APP_ENV'] !== "local") {
            return response(null, 404);
        }

        if(is_null($request->input('user_id')) || !is_numeric($request->input('user_id')))
        {
            $message = ['code' => 'missing_parameter', 'message' => 'Field user_id is missing.'];
            return response()->json($message, 400);
        }

        if(is_null($request->input('country')))
        {
            $message = ['code' => 'missing_parameter', 'message' => 'Field country is missing.'];
            return response()->json($message, 400);
        } else {
            if(!in_array($request->input('country'), config('app.countries'))) {
                $message = ['code' => 'country_invalid', 'message' => 'Invalid country.'];
                return response()->json($message, 400);
            }
        }

        $redis_recovery_pw = new RecoveryPasswordRedis($request->input('user_id'), $request->input('country'), "");

        $secret = $redis_recovery_pw->getSecret();

        if (empty($secret)) {
            return response(null, 404);
        }

        return response()->json(["secret" => $secret], 200);
    }

    private function validateRequest(Request $request)
    {
        if(is_null($request->input('user_id')) || !is_numeric($request->input('user_id')))
        {
            return ['code' => 'missing_parameter', 'message' => 'Field user_id is missing.'];
        }

        if(is_null($request->input('email')) || !is_string($request->input('email')))
        {
            return ['code' => 'missing_parameter', 'message' => 'Field email is missing.'];
        } else {
            if(!filter_var($request->input('email'), FILTER_VALIDATE_EMAIL))
            {
                return ['code' => 'email_format', 'message' => 'Invalid mail format.'];
            }
        }

        if(is_null($request->input('country')))
        {
            return ['code' => 'missing_parameter', 'message' => 'Field country is missing.'];
        } else {
            if(!in_array($request->input('country'), config('app.countries'))) {
                return ['code' => 'country_invalid', 'message' => 'Invalid country.'];
            }
        }

        if(is_null($request->input('secret')))
        {
            return ['code' => 'missing_parameter', 'message' => 'Field secret is missing.'];
        }

        if(is_null($request->input('password')))
        {
            return ['code' => 'missing_parameter', 'message' => 'Field password is missing.']; 
        } else {
            $regex = '/^(?=.*\d)(?=.*[ña-Ñz])(?=.*[ÑA-Z])(?=.*[ña-zÑA-Z]).{8,255}$/';
            if(!preg_match($regex, $request->input('password'))) {
                return ['code' => 'password_politic', 'message'=> 'The password must contain at least 8 characters. At least one number. At least an upper letter. At least lower letter'];
            }
        }

        return [];
    }


    private function getRecoveryUrl(int $user_id, string $country, string $email, string $secret)
    {

        return "https://" .
                $_ENV[strtoupper($country).'_DOMAIN'] . 
                $_ENV["LOGIN_V2_ROUTE"] . 
                '/checklink?user_id=' . 
                $user_id . 
                '&email=' . 
                urlencode($email) . 
                '&secret='.$secret;
    }


    private function generateSecret(int $user_id)
    {
        $secret  = $user_id . (new \DateTime())->getTimestamp();
        $secret_hash = hash('sha256', $secret);

        return $secret_hash;
    }

    private function mockRecoveryPasswordService(string $email, string $recovery_url, $user): void
    {
        $recovery_service = new RecoveryPasswordService;
        $recovery_service->sendRecoveryPasswordEmail($email, $recovery_url, $user);
    }

}
