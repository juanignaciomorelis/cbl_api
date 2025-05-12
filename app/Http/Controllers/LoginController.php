<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Services\JwtService;
use App\Http\Services\ValidateCountryService;
use App\Http\Services\ValidationCodeService;
use App\Http\Services\UserService;
use App\Models\UsuariosConfirmacion;
use App\Http\Services\LoginService;
use App\Http\Services\HubSpotApi;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;

class LoginController extends Controller
{

    public function __construct()
    {

    }


    public function login(Request $request)
    {
        $loginService = new LoginService($request);
        $login = $loginService->login();

        return response()->json($login['body'], $login['http_code']);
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

        $jwt_service = $this->mockJwtService();
        $jwt_decode  = $jwt_service->decode($jwt);

        if(is_null($jwt_decode) || !isset($jwt_decode->userId) || !isset($jwt_decode->country))
        {
            return response()->json(['code'=>'jwt_invalid','message'=>'Invalid jwt.'], 401);
        }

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

        $user_code = $request->input('code');

        if(!ValidateCountryService::validate($jwt_decode->country))
        {
            return response()->json(['code'=>'country_invalid','message'=>'Invalid country.'], 400);
        }


        //TODO: TENER EN CUENTA USUARIOS ADICIONALES, ES NECESARIA LA CONFIRMACIÓN?
        $user_id = $jwt_decode->userId;

        $validation_service = new ValidationCodeService($user_id, $jwt_decode->country);
        $validate_code = $validation_service->validateCode($user_code);

        $usuario_confirmacion = UsuariosConfirmacion::on($jwt_decode->country)->where(['IDUsuario' => $user_id])->first();

        if($validate_code === false)
        {
            $intentos = $usuario_confirmacion->Intentos + 1;

            $usuario_confirmacion->update(['Intentos' => $intentos]);

            return response()->json(['code'=>'code_invalid','message'=>'The user code is invalid.'], 400);
        } else {
            $usuario_confirmacion->update(['Confirmacion' => 1, 'FechaConfirmacion' => date('Y-m-d H:i:s')]);

            if ( App::environment() != 'local' ) {
                $hubSpotApi = new HubSpotApi();
                $hubSpotApi->accountVerifiedNotification($jwt_decode->email);
            }

        }

        $validation_service->deleteCode($validate_code);

        return response()->json(null, 200);
    }

    /**
     * Allows validate if jwt is valid.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function validateJwt(Request $request)
    {
        $regex = '/^[A-Za-z0-9-_=]+\.[A-Za-z0-9-_=]+\.?[A-Za-z0-9-_.+\=]*$/';
        $jwt = str_replace(' ', '', str_replace('Bearer', '', $request->header('Authorization')));

        $body = null;
        $httpCode = 401;

        if( !is_null($jwt)
            && strlen($jwt) <= 9000
            && preg_match($regex, $jwt)
            && !is_null($request->input('country'))
            && in_array($request->input('country'), config('app.countries'))
        )
        {
            $jwtServiceObj = $this->mockJwtService();
            $user_id = $jwtServiceObj->returnUserId($request->input('country'), $jwt);

            if($user_id) {
                $body =  ["id" => (int) $user_id];
                $httpCode = 200;
            }
        }


        return response()->json($body, $httpCode);
    }

    /**
     * Allows to refresh jwt.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function refreshJwt(Request $request)
    {
        $jwt = $request->header('Authorization');

        $jwtServiceObj = $this->mockJwtService();

        $decoded = $jwtServiceObj->decode($jwt);

        $jwtServiceObj->deleteJwtRedisByUSer($jwt, $decoded->country);

        $userId = $decoded->additional_id ? $decoded->additional_id : $decoded->userId;

        $user = $this->mockUserService()->getUserById($decoded->country, $userId, $decoded->is_additional);

        list($jwt, $payload) = $jwtServiceObj->generate($user, $decoded->country);
        $jwtServiceObj->saveJwtRedis($jwt, $user, $payload, $decoded->country);

        return response()->json(["jwt" => $jwt]);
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

        $jwtServiceObj = $this->mockJwtService();

        $decoded = $jwtServiceObj->decode($jwt);

        $jwtServiceObj->deleteJwtRedisByUSer($jwt, $decoded->country);

        $this->clearCache($decoded);

        return response(['code' => 'logout', 'message' => 'Success Logout'], 200);
    }


    // /**
    //  * example.
    //  *
    //  * @param  \Illuminate\Http\Request  $request
    //  * @return \Illuminate\Http\Response
    //  */
    // public function example(Request $request)
    // {
    //     return response(null, 200);
    // }

    private function mockJwtService()
    {
        return new JwtService();
    }

    private function mockValidationCodeService(int $userId, string $country)
    {
        return new ValidationCodeService($userId, $country);
    }

    private function mockUserService()
    {
        return new UserService();
    }

    private function clearCache($decoded): void
    {
        if (Cache::has('net_service_access_token_user_' . $decoded->country . '_' . $decoded->userId)){
            Cache::forget('net_service_access_token_user_' . $decoded->country . '_' . $decoded->userId);
        }
    }
}
