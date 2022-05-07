<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Usuario;
use App\Repositories\Redis\RedisRepository;
use App\Http\Services\JwtService;
use App\Http\Services\ValidationCodeService;
use Illuminate\Support\Facades\Redis;


/*
    ACA IRÍA LA LOGICA DE SSO...SI LA HUBIESEMOS TRABAJADO EN EL BACK.
*/
class LoginController extends Controller
{

    const COUNTRY_CODE = [
        'Argentina' => 'ar',
        'Uruguay'   => 'uy',
        'Chile'     => 'cl'
    ];
    const PREFIX_JWT = "jwt_";
    const TTL_JWT = 72000; //20 hours

    /**
     * User login.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function login(Request $request)
    {   
        $email = $request->input('email');
        $password = $request->input("password");

        $user = Usuario::where('Email', $email)->where("Pwd", $password)->first();

        if (!$user) {
            $message = ['code'=>'login_credentials','message'=>'Incorrect email or password.'];
            return response()->json($message, 400);
        }

        $jwt = $this->mockJwtService()->generate($user);

        $redisClient = Redis::connection(self::COUNTRY_CODE[$user->Pais]);
        $redisClient->set(
            self::PREFIX_JWT . $user->IDUsuario,
            $jwt
        );
        $redisClient->expire(self::PREFIX_JWT . $user->IDUsuario, self::TTL_JWT);

        return response(json_encode(["jwt" => $jwt]), 200);
    }
    
    /**
     * Recovery user password.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function passwordRecovery(Request $request)
    {
        //Ejemplo de obtención de value del request
        $password = $request->input("password");

        return response($password, 200);
    }


    /**
     * Validate Code
     * 
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response 
     */
    public function validateCode(Request $request)
    {
        $jwt  = $request->header('Authorization');

        if(is_null($request->input('code')))
        {
            return response()->json(['code'=>'code_missing','message'=>'The code parameter is missing.'], 400);
        } else {
            if(!is_numeric($request->input('code')))
            {
                return response()->json(['code'=>'code_format','message'=>'The code parameter must be numeric.'], 400);
            }
            if(strlen($request->input('code')) != 6) {
                return response()->json(['code'=>'code_len','message'=>'The code len must be 6.'], 400);
            }
        }

        $jwt_user_id = 3385;
        $user_code = $request->input('code');

        $jwt_service = $this->mockJwtService();
        //$jwt_decode  = $jwt_service->decode($jwt);
        $jwt_decode = ['country' => 'Chile', 'userId' => 3385];

        if(!isset(self::COUNTRY_CODE[$jwt_decode['country']]))
        {
            return response()->json(['code'=>'country_invalid','message'=>'Invalid country.'], 400);
        }

        $user_country = self::COUNTRY_CODE[$jwt_decode['country']];

        $user_id = $jwt_decode["userId"];

        $validation_service = new ValidationCodeService($user_id, $user_country);
        $validate_code = $validation_service->validateCode($user_code);
        
        return $validate_code;
    }

    /**
     * User logout.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function logout(Request $request)
    {   
        $jwt = $request->header('Authorization');

        $decoded = $this->mockJwtService()->decode($jwt);

        $redisClient = Redis::connection(self::COUNTRY_CODE[$decoded->country]);
        $redisClient->del(self::PREFIX_JWT . $decoded->userId);

        return response(null, 200);
    }


    private function mockJwtService()
    {
        return new JwtService();
    }


    public function example()
    {
        return json_encode("");
    }



}
