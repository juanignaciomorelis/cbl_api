<?php

namespace App\Http\Services;

use Illuminate\Support\Facades\DB;
use App\Models\Usuario;
use App\Models\UsuariosAdicionales;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use App\Repositories\Redis\JwtRedis;
use App\Repositories\Mssql\PlanesPagosRepository;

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
    public function generate($user, $country)
    {
        $payload = $this->generatePayload($user, $country);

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
        $jwt = $this->clearJwt($jwt);
        return $this->mockJwtRedis($country)->getJwtUserId($jwt);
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
        $jwtRedisObj = $this->mockJwtRedis($country);
        $jwtRedisObj->storeJwt($jwt, $user->IDUsuario, $ttl);
    }

    /**
     * Allows to delete JWT token from redis.
     *
     * @param  int $userId
     * @param  string $country
     * @return void
     */
    public function deleteJwtRedisByUSer(string $jwt, string $country) : void
    {
        $jwt = $this->clearJwt($jwt);
        $jwtRedisObj = $this->mockJwtRedis($country)->deleteJwt($jwt);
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
        $jwt = $this->clearJwt($jwt);
        return $this->mockJwtRedis($jwtDecoded->country)->existJwt($jwt);
    }

    public function clearJwt(string $jwt)
    {
        return trim(str_replace("Bearer", "", $jwt));
    }

    private function generatePayload($user, $country)
    {
        $jwtExp = (time() + self::TTL_JWT);

        $verificationExp =  strtotime(date('Y-m-d H:i:s', strtotime('+24 hour', strtotime($user->FechaAlta))));

        if(!$user->IDUsuarioAdicional && !is_null($user->usuarioconfirmacion)) {
            $emailVerified = (is_null($user->usuarioconfirmacion->Confirmacion) || $user->usuarioconfirmacion->Confirmacion == 1) ? true : false;
        } else {
            $emailVerified = true;
        }
        
        if ($emailVerified === false && !is_null($verificationExp) && time() < $verificationExp && $verificationExp < $jwtExp) {
            $jwtExp = $verificationExp;
        }

        $userId = (isset($user->IDUsuarioAdicional) && $user->IDUsuarioAdicional != 0) ? $user->IDUsuarioAdicional : $user->IDUsuario;

        $planespagos_repository = new PlanesPagosRepository($user->IDUsuario, $country);

        $actualPlan = $planespagos_repository->getCurrentPlan();


/*
        $user_type = $user->Tipo;
        $fechaAlta = $user->FechaAltaAdicional;
        $user->additionalId = $userId;
        $isAdditional = true;
*/
/*
      caso1:
        me logeo como principal
        cambio de empresa a otro principal

      caso2:
        me logeo como adicional (8700)
        cambio de empresa (termino siendo titular, 33700) pero mantengo el adicional

        caso3:
      me logeo como principal con 1 empresa

      caso4:
      me logeo como adiocional con solo una empresa

      caso5:
        me logeo como empresa hija
        cambio de empresa a otra
*/

        if ($user->IDUsuarioAdicional > 0) {
            $user_type = $user->Tipo;
            $fechaAlta = $user->FechaAltaAdicional;
            $isAdditional = true;
            $additionalId = $user->IDUsuarioAdicional;
        } else {
            $user_type = "A";
            $fechaAlta = $user->FechaAlta;
            $isAdditional = false;
            $additionalId = null;

            if (isset($user->additionalId) && !empty($user->additionalId)) {
                //$user_type = $user->Tipo; deberia heredar del adicional como el additionalID, ej additional type
                //$fechaAlta = $user->FechaAlta; averiguear.
                $isAdditional = true;
                $additionalId = $user->additionalId;
            }
        }
        
        return [
            'data' => [
                'userId'    => $userId,
                'business_name' => $user->RazonSocial,
                'cuit' => $user->CUIT,
                'logo' => $user->Logo,
                'plan_id' => $actualPlan->plan->IDPlan,
                'plan_name' => $actualPlan->plan->Nombre,
                'email'     => $user->Email,
                'promotion_code' => (string) $user->CodigoPromo,
                'is_additional' => $isAdditional,
                'parent_id' => ((int) $user->IDUsuarioPadre) ? $user->IDUsuarioPadre : null,
                'user_type' => (string) $user_type,
                'sign_up_date' => (string) $fechaAlta,
                'country'   => config('countries.name_reverse')[$user->Pais],
                'additional_id' => $additionalId,
                'verified'  => $emailVerified,
                'verification_exp' => $verificationExp,
            ],
            "iss" => self::IIS,
            "iat" => time(),
            "exp" => $jwtExp
        ];
    }

    private function mockJwtRedis(string $userCountry)
    {
        return new JwtRedis($userCountry);
    }
}
