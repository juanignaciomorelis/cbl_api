<?php

namespace App\Http\Services;

use App\Http\Services\JwtService;
use App\Models\Usuario;

class ZendeskService extends Service
{
    public function getZendeskJwt(string $auth)
    {
        $JwtService = $this->JwtService();

        $userData = $JwtService->decode($auth);
        $user = Usuario::on($userData->country)->where('IDUsuario', $userData->userId)->first();
        $userData->email = $user->Email;

        return $JwtService->generateZendeskJWT($userData);
    }

    private function JwtService()
    {
        return new JwtService();
    }
}