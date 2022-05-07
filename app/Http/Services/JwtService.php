<?php

namespace App\Http\Services;

use Illuminate\Support\Facades\DB;
use App\Models\Usuario;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JwtService
{
    const ABS_KEYS_PATH = __DIR__."/../../../tmp_security/";
    const PUBLIC_KEY = "jwtRS256.key.pub";
    const PRIVATE_KEY = "jwtRS256.key";
    const ALGORITHM = "RS256";
    const IIS = "https://contabilium.com";
    
    /**
     * Allows to generate JWT token.
     *
     * @param  Usuario $user
     * @return mixed //string
     */
    public function generate(Usuario $user)
    {
        $payload = $this->generatePayload($user);

        $privateKey = file_get_contents(self::ABS_KEYS_PATH . self::PRIVATE_KEY);

        $token = JWT::encode($payload, $privateKey, self::ALGORITHM);

        return $token;
    }

    /**
     * Allows to decode JWT token.
     *
     * @param  string $jwt
     * @return object|null $data
     */
    public function decode(string $jwt)
    {
        $jwt = str_replace("Bearer ", "", $jwt);

        $publicKey = file_get_contents(self::ABS_KEYS_PATH . self::PUBLIC_KEY);

        try {
            $decoded = JWT::decode($jwt, new Key($publicKey, self::ALGORITHM));
        } catch (\Exception $e) {
            return null;
        }

        return $decoded->data;
    }

    private function generatePayload(Usuario $user)
    {
        return [
            'data' => [
                'userId' => $user->IDUsuario,
                'email' => $user->Email,
                'country' => $user->Pais,
                'verified' => false,
                'verification_ttl' => 123456
            ],
            "iss" => self::IIS,
            "iat" => 1531498466
        ];
    }
}
