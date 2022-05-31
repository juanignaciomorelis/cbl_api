<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Usuario;
use App\Http\Services\JwtService;
use App\Http\Services\ValidationCodeService;


/*
    ACA IRÍA LA LOGICA DE SSO...SI LA HUBIESEMOS TRABAJADO EN EL BACK.
*/
class LoginController extends Controller
{
    //deberia estar en otro lugar
    const COUNTRY_CODE = [
        'ar' => 'Argentina',
        'uy' => 'Uruguay',
        'cl' => 'Chile'
    ];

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

        $jwtServiceObj = $this->mockJwtService();
        $jwt = $jwtServiceObj->generate($user);
        $jwtServiceObj->saveJwtRedis($jwt, $user);

        /*$validationCodeServiceObj = $this->mockValidationCodeService($user->IDUsuario, $user->Pais);
        $code = $validationCodeServiceObj->generateEmailVerificationCode();

        if (is_null($code)) {

            $message = ['code'=>'code_no_generated','message'=>'You must to send a new verification code.'];
            return response()->json($message, 400);
        }

        $validationCodeServiceObj->sendConfirmationEmail($user, (json_decode($code))->code);
        */

        return response()->json(["jwt" => $jwt]);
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
        
        $user_code = $request->input('code');

        $jwt_service = $this->mockJwtService();
        $jwt_decode  = $jwt_service->decode($jwt);

        if(!isset(self::COUNTRY_CODE[$jwt_decode->country]))
        {
            return response()->json(['code'=>'country_invalid','message'=>'Invalid country.'], 400);
        }

        $user_country = $jwt_decode->country;

        $user_id = $jwt_decode->userId;

        $validation_service = new ValidationCodeService($user_id, $jwt_decode->country);
        $validate_code = $validation_service->validateCode($user_code);

        if($validate_code === false){
            return response()->json(['code'=>'code_invalid','message'=>'The user code is invalid.'], 400);
        }

        $validation_service->deleteCode($validate_code);
        return response()->json([], 200);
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
