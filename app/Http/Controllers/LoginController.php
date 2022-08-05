<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Usuario;
use App\Http\Services\JwtService;
use App\Http\Services\ValidateCountryService;
use App\Http\Services\ValidationCodeService;
use App\Http\Services\UserService;
use App\Models\UsuariosConfirmacion;


/*
    ACA IRÍA LA LOGICA DE SSO...SI LA HUBIESEMOS TRABAJADO EN EL BACK.
*/
class LoginController extends Controller
{

    public function __construct()
    {

    }

    /**
     * User login.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function login(Request $request)
    {   
        $requestValid = $this->validateRequest($request);
        if(isset($requestValid['code'])) {
            return response()->json($requestValid, 400);
        }

        $email = $request->input('email');

        $password = $request->input('password');
	    $country = config('countries.name')[$request->input('country')];

        $message = ['status' => false, 'code'=>'login_credentials','message'=>'Incorrect email or password.'];

        $user_service = $this->mockUserService();

        $user = $user_service->userExists($request->country, $email);
        
        if (!$user) {
            return response()->json($message, 400);
        }

        $user_tipo = isset($user->Tipo) ? $user->Tipo : 'A';
        $user_padre = isset($user->IDUsuarioAdicional) ? $user->IDUsuario : null;

        if ($user->EstaBloqueado) {
            $message = ['code'=>'blocked_user','message'=>'User blocked for security purposes.'];
            return response()->json($message, 400);
        }

        
        if ((string)$user->Pwd !== (string)$password) {
            $cantIntentos = (int)$user->CantIntentos + 1;

            $user->update(['CantIntentos' => $cantIntentos]);
            if ($cantIntentos === 3) {
                $user->update(['EstaBloqueado' => 1]);
                $message = ['code'=>'blocked_user','message'=>'User blocked for security purposes.'];
            } else {
                $message = ['code'=>'login_credentials','message'=>'Incorrect email or password.'];
            }

            return response()->json($message, 400);
        } else if ( (string) $user->Pwd == (string) $password && $user_tipo == 'T' )
        {
            $user->update(['EstaBloqueado' => 1]);
            return response()->json(['code'=>'blocked_user','message'=>'User blocked for security purposes.'], 400);
        }

        if($user_padre)
        {
            $user_padre = Usuario::on($request->input('country'))->where('IDUsuario', $user_padre)->where('Pais', $country)->first();
            if(!$user_padre->Activo)
            {
                return response()->json(['code'=>'login_credentials','message'=>'Incorrect email or password.'], 400);
            }
        }

        if ($user->CantIntentos > 0) {
            $user->update(['CantIntentos' => 0]);
        }

        $user->esAdicional = false;
        
        //La tabla UsuariosAdicionales no tiene campo pais, asi que se lo agrego al modelo.
        if(!isset($user->Pais)) {
            $user_country = config('countries.name')[$request->input('country')];
            $user->Pais = $user_country;
            $user->esAdicional = true;
        }

        $jwtServiceObj = $this->mockJwtService();
        list($jwt, $payload) = $jwtServiceObj->generate($user);
        $jwtServiceObj->saveJwtRedis($jwt, $user, $payload, $request->input('country'));

        return response()->json(["jwt" => $jwt]);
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

        $user = $this->mockUserService()->userExists($decoded->country, $decoded->email);

        list($jwt, $payload) = $jwtServiceObj->generate($user);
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

        return response(['code' => 'logout', 'message' => 'Success Logout'], 200);
    }


    public function validateRequest(Request $request)
    {
        if(is_null($request->input('country')))
        {
            return ['code' => 'parameter_missing', 'message' => '\'country\' parameter is required.'];
        } else {
            if(!ValidateCountryService::validate(str_replace(' ', '', $request->input('country'))))
            {
                return ['code' => 'parameter_missing', 'message' => 'Country no valid or missing.'];
            }
        }

        if(is_null($request->input('email')))
        {
            return ['code' => 'parameter_missing', 'message' => '\'email\' parameter is required.'];
        }

        if(is_null($request->input('password')))
        {
            return ['code' => 'parameter_missing', 'message' => '\'password\' parameter is required.'];
        }
        

        return [];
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
}
