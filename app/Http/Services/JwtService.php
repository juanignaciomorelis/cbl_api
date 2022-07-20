<?php

namespace App\Http\Services;

use Illuminate\Support\Facades\DB;
use App\Models\Usuario;
use App\Models\UsuariosAdicionales;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use App\Repositories\Redis\JwtRedis;

class JwtService
{
    const ABS_KEYS_PATH = __DIR__."/../../../tmp_security/";
    const PUBLIC_KEY = "jwtRS256.key.pub";
    const PRIVATE_KEY = "jwtRS256.key";
    const ALGORITHM = "RS256";
    const IIS = "https://contabilium.com";
    const TTL_JWT = 72000; //20 hours


    /**
     * Allows to generate JWT token.
     *
     * @param  Usuario|UsuariosAdicionales $user
     * @return array
     */
    public function generate($user)
    {
        $payload = $this->generatePayload($user);

        $privateKey = file_get_contents(self::ABS_KEYS_PATH . self::PRIVATE_KEY);

        $token = JWT::encode($payload, $privateKey, self::ALGORITHM);

        return [$token, $payload];
    }

    /**
     * Allows to decode JWT token.
     *
     * @param  string $jwt
     * @return object|null $data
     */
    public function decode(string $jwt)
    {
        $jwt = $this->clearJwt($jwt);

        $publicKey = file_get_contents(self::ABS_KEYS_PATH . self::PUBLIC_KEY);

        try {
            $decoded = JWT::decode($jwt, new Key($publicKey, self::ALGORITHM));
        } catch (\Exception $e) {
            return null;
        }

        return $decoded->data;
    }

    /**
     * Return jwt user id, if exists.
     *
     * @param  string $country
     * @param  string $jwt
     * @return int|null $data
     */
    public function returnUserId(string $country, string $jwt)
    {
        $mockJwtRedis = $this->mockJwtRedis($country);
        
        return $mockJwtRedis->getJwtUserId($jwt);
    }

    /**
     * Allows to save JWT token in redis.
     *
     * @param  string $jwt
     * @param  Usuario|UsuarioAdicional $user Object 
     * @param  array $payload JWT payload
     * @param  string $country
     * @return void
     */
    public function saveJwtRedis(string $jwt, $user, array $payload, string $country) : void
    {
        $ttl = $payload["exp"] - time();
        $jwtRedisObj = $this->mockJwtRedis($country, $user->IDUsuario);
        $jwtRedisObj->storeJwt($jwt, $ttl);
    }

    /**
     * Allows to delete JWT token from redis.
     *
     * @param  int $userId
     * @param  string $country
     * @return void
     */
    public function deleteJwtRedisByUSer(int $userId, string $country) : void
    {
        $jwtRedisObj = $this->mockJwtRedis($country, $userId)->deleteJwt();
    }

    /**
     * Allows to verify if jwt exist in redis.
     *
     * @param  string $jwt
     * @param  object $jwtDecoded
     * @return bool
     */
    public function existJwtRedis(string $jwt, $jwtDecoded) : bool
    {
        return $this->mockJwtRedis($jwtDecoded->country, $jwtDecoded->userId)->existJwt($jwt);
    }

    public function clearJwt(string $jwt)
    {
        return trim(str_replace("Bearer", "", $jwt));
    }

    private function generatePayload($user)
    {
        $jwtExp = (time() + self::TTL_JWT);

        if(!$user->esAdicional && !is_null($user->usuarioconfirmacion)) {
            $emailVerified = (is_null($user->usuarioconfirmacion->Confirmacion) || $user->usuarioconfirmacion->Confirmacion == 1) ? true : false;
            $verificationExp = is_null($user->usuarioconfirmacion->FechaExpiracionVerificacion) ? null : strtotime($user->usuarioconfirmacion->FechaExpiracionVerificacion);
        } else {
            $emailVerified = true;
            $verificationExp = null;
        }
        

        if ($emailVerified === false && !is_null($verificationExp) && time() < $verificationExp && $verificationExp < $jwtExp) {
            $jwtExp = $verificationExp;
        }

        return [
            'data' => [
                'userId'    => $user->IDUsuario,
                'email'     => $user->Email,
                'country'   => config('countries.name_reverse')[$user->Pais],
                'verified'  => $emailVerified,
                'verification_exp' => $verificationExp
            ],
            "iss" => self::IIS,
            "iat" => time(),
            "exp" => $jwtExp
        ];
    }

    private function mockJwtRedis(string $userCountry, $userId = null)
    {
        return new JwtRedis($userCountry, $userId);
    }
}
