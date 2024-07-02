<?php

namespace App\Http\Services;

use Illuminate\Support\Facades\DB;
use App\Models\Usuario;
use App\Models\UsuariosAdicionales;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use App\Repositories\Redis\JwtRedis;
use App\Repositories\Mssql\PlanesPagosRepository;
use App\Repositories\Mssql\UsuariosRepository;
use App\Http\Helper\PhoneHelper;
use App\Repositories\Mssql\MonedasRepository;
use DateTime;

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

        $isAdditional   = $this->isAdditional($user);
        $isChildren     = $this->isChildren($user);
        
        $userId = $user->IDUsuario;

        $planespagos_repository = new PlanesPagosRepository($userId, $country);
        $monedaRepository = new MonedasRepository($userId, $country);

        $multiCurrency = $monedaRepository->hasMultiCurrency();

        $idUserPlan = $user->IDUsuarioPadre ? $user->IDUsuarioPadre : $userId;
        $actualPlan = $planespagos_repository->getCurrentPlan($idUserPlan);

        $firstPayment = $planespagos_repository->getFirstPayment($idUserPlan);
        $lastPayment = $planespagos_repository->getLastPayment($idUserPlan);

        $actualDay      = new DateTime();
        $expiredPlanDay = new DateTime($actualPlan->FechaFinPlan);
        $daysExpired    = null;

        if ($actualDay->format('Y-m-d') > $expiredPlanDay->format('Y-m-d')) 
        {
            $dayDiff        = $actualDay->diff($expiredPlanDay);
            $daysExpired    = (int) $dayDiff->days;
        } 
        elseif ($actualDay->format('Y-m-d') == $expiredPlanDay->format('Y-m-d')){
            $daysExpired    = 0;
        }

        $userEmail = $user->Email;

        if (isset($user->originalLoginEmail) && $user->originalLoginEmail != $user->Email){
            $userEmail = $user->originalLoginEmail;

        }
        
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

            #due change company from additional user i need keep the original data.
            if (isset($user->additionalId) && !empty($user->additionalId)) {
                $user_type = $user->additionalType;
                $isAdditional = true;
                $additionalId = $user->additionalId;
            }
        }

        $userPhone  = null;
        $hasPhone   = $this->hasPhone($user);
        $phone      = $user->Telefono;
        
        if (!$hasPhone && ( $user->IDUsuarioAdicional > 0 || $isChildren ))
        {
            $usersRepository = new UsuariosRepository($userId, $country);
            $phone  = $usersRepository->getPhone($idUserPlan);
        }

        if ($phone) {
            $phoneHelper = new PhoneHelper();
            $phone = $phoneHelper->phoneParsed($phone);
            if ($phone != "") {
                $userPhone = $phone;
            
            }
        }
        
         #due change company from additional user i need keep the original data.
            if (isset($user->additionalId) && !empty($user->additionalId)) {
                $user_type = $user->additionalType;
                $isAdditional = true;
                $additionalId = $user->additionalId;
            }

        $userPhone  = null;
        $hasPhone   = $this->hasPhone($user);
        $phone      = $user->Telefono;
        
        if (!$hasPhone && ( $user->IDUsuarioAdicional > 0 || $isChildren ))
        {
            $usersRepository = new UsuariosRepository($userId, $country);
            $phone  = $usersRepository->getPhone($idUserPlan);
        }

        if ($phone) {
            $phoneHelper = new PhoneHelper();
            $phone = $phoneHelper->phoneParsed($phone);

            if ($phone != "") {
                $userPhone = $phone;
            }
        }

        $accountingModule = $this->accountingModule($user,$actualPlan->plan);

        return [
            'data' => [
                'userId'              =>  $userId,
                'business_name'       =>  $user->RazonSocial,
                'cuit'                =>  $user->CUIT,
                'logo'                =>  $user->Logo,
                'plan_id'             =>  $actualPlan->plan->IDPlan,
                'plan_name'           =>  $actualPlan->plan->Nombre,
                'account_plan'        =>  $accountingModule,
                'plan_days_expired'   =>  $daysExpired,
                'plan_name'           =>  $actualPlan->plan->Nombre,
                'annual_plan'         =>  (int) $actualPlan->PagoAnual,
                'email'               =>  $userEmail,
                'phone'               =>  $userPhone,
                'promotion_code'      =>  (string) $user->CodigoPromo,
                'is_additional'       =>  $isAdditional,
                'parent_id'           =>  $isChildren ? $user->IDUsuarioPadre : null,
                'user_type'           =>  (string) $user_type,
                'sign_up_date'        =>  (string) $fechaAlta,
                'plan_expire_at'      =>  $actualPlan->FechaFinPlan, 
                'automatic_debit'     =>  (bool) $user->TieneDebitoAutomatico,
                'country'             =>  config('countries.name_reverse')[$user->Pais],
                'additional_id'       =>  $additionalId,
                'multi_currency'      =>  $multiCurrency,
                'verified'            =>  $emailVerified,
                'verification_exp'    =>  $verificationExp,
                'first_payment_date'  =>  $firstPayment ? $firstPayment->FechaDePago : null,
                'first_payment_status'=>  $firstPayment ? $firstPayment->Estado : null,
                'last_payment_date'   =>  $lastPayment ? $lastPayment->FechaDePago : null,
                'last_payment_status' =>  $lastPayment ? $lastPayment->Estado : null
            ],
            "iss" => self::IIS,
            "iat" => time(),
            "exp" => $jwtExp
        ];
    }
    
    /**
     * Allows to generate JWT token for Zendesk.
     *
     * @param  object $userData
     * @return string
     */
    public function generateZendeskJWT($userData)
    {
        $payload = [
            "external_id" => (string)$userData->userId,
            "scope" => "user",
            "name" => $userData->business_name . " #" . (string)$userData->userId,
            "email" => $userData->email,
            "email_verified" => true
        ];

        return JWT::encode($payload, $_ENV['ZENDESK_KEY'], $_ENV['ZENDESK_KEY_ALG'], $_ENV['ZENDESK_KEY_ID']);
    }
    
    public function isAdditional($user) : bool
    {
        return $user->IDUsuarioAdicional ? true : false;        
    }


    public function isChildren($user) : bool 
    {
        return $user->IDUsuarioPadre ? true : false;
    }


    public function hasPhone($user) : bool
    {
        return $user->Telefono ? true : false;
    }
    

    public function accountingModule($user, $plan) : bool
    {
        return $plan->Nombre == "Full" && $user->UsaPlanCorporativo ? true : false;
    }


    private function mockJwtRedis(string $userCountry)
    {
        return new JwtRedis($userCountry);
    }
}
