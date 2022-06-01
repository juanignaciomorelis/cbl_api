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

        $url_recovery = $this->getRecoveryUrl($secret);

        $this->mockRecoveryPasswordService($email, $url_recovery, $user);
        
        return response()->json([$url_recovery], 200);

    }


    private function getRecoveryUrl(string $secret)
    {
        return $_ENV['APP_URL'] . 'recovery?token='.$secret;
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
