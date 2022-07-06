<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Usuario;
use App\Http\Services\JwtService;
use App\Http\Services\ValidateCountryService;
use App\Http\Services\ValidationCodeService;
use App\Models\UsuariosAdicionales;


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
        if(!$requestValid['status']) {
            return response()->json($requestValid, 400);
        }

        $email = $request->input('email');

        $password = $request->input('password');
	    $country = config('countries.name')[$request->input('country')];

        $user = Usuario::on($request->input('country'))->where('Email', $email)->where("Pwd", $password)->where("Pais", $country)->first();


        $message = ['status' => false, 'code'=>'login_credentials','message'=>'Incorrect email or password.'];
        //Si el usuario chequeo si existe en UsuariosAdicionales.
        if(!$user){
            $user = UsuariosAdicionales::on($request->input('country'))->where('Email', $email)->where("Pwd", $password)->first();
            if(!$user) {
                return response()->json($message, 400);
            } else {
                $parent_user = Usuario::on($request->input('country'))->where('IDUsuario', $user->IDUsuario)->where("Pais", $country)->first();
                if(!$parent_user)
                {
                    return response()->json($message, 400);
                }
            }
            //El usuarioadicional no tiene campo Pais, se lo agrego.
            $user->Pais = $country;
        }

        if (!$user) {
            
            return response()->json($message, 400);
        }

        $jwtServiceObj = $this->mockJwtService();
        $jwt = $jwtServiceObj->generate($user);
        $jwtServiceObj->saveJwtRedis($jwt, $user, $request->input('country'));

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
            return response()->json(['status' => false, 'code'=>'jwt_invalid','message'=>'Invalid jwt.'], 401);
        }

        if(is_null($jwt)){
            return response()->json(['status' => false, 'code'=>'jwt_missing','message'=>'Missing JWT.'], 400);
        }

        if(is_null($request->input('code')))
        {
            return response()->json(['status' => false, 'code'=>'code_missing','message'=>'The code parameter is missing.'], 400);
        } else {
            if(!is_numeric($request->input('code')))
            {
                return response()->json(['status' => false, 'code'=>'code_format','message'=>'The code parameter must be numeric.'], 400);
            }
            if(strlen($request->input('code')) != 6) {
                return response()->json(['status' => false, 'code'=>'code_len','message'=>'The code len must be 6.'], 400);
            }
        }
        
        $user_code = $request->input('code');

        if(!ValidateCountryService::validate($jwt_decode->country))
        {
            return response()->json(['status' => false, 'code'=>'country_invalid','message'=>'Invalid country.'], 400);
        }

        

        $user_id = $jwt_decode->userId;

        $validation_service = new ValidationCodeService($user_id, $jwt_decode->country);
        $validate_code = $validation_service->validateCode($user_code);

        if($validate_code === false){
            return response()->json(['status' => false, 'code'=>'code_invalid','message'=>'The user code is invalid.'], 400);
        } else {
            Usuario::on($jwt_decode->country)->where(['IDUsuario' => $user_id])->update(['EmailVerificado' => true]);
        }

        $validation_service->deleteCode($validate_code);

        return response()->json(['status' => false, 'code' => '', 'message' => ''], 200);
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

        $jwtServiceObj->deleteJwtRedisByUSer($decoded->userId, $decoded->country);

        return response(['status' => true, 'code' => 'logout', 'message' => 'Success Logout'], 200);
    }


    public function validateRequest(Request $request)
    {
        if(is_null($request->input('country')))
        {
            return ['status' => false, 'code' => 'parameter_missing', 'message' => '\'country\' parameter is required.'];
        } else {
            if(!ValidateCountryService::validate($request->input('country')))
            {
                return ['status' => false, 'code' => 'parameter_missing', 'message' => 'Country no valid or missing.'];
            }
        }

        if(is_null($request->input('email')))
        {
            return ['status' => false, 'code' => 'parameter_missing', 'message' => '\'email\' parameter is required.'];
        }

        if(is_null($request->input('password')))
        {
            return ['status' => false, 'code' => 'parameter_missing', 'message' => '\'password\' parameter is required.'];
        }
        

        return ['status' => true, 'code' => 'parameter_missing', 'message' => ''];
    }

    /**
     * example.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function example(Request $request)
    {
        var_dump($request->header());

        return response(null, 200);
    }

    private function mockJwtService()
    {
        return new JwtService();
    }

    private function mockValidationCodeService(int $userId, string $country)
    {
        return new ValidationCodeService($userId, $country);
    }
}
