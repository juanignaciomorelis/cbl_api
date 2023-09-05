<?php

namespace App\Http\Controllers;

use App\Http\Services\EmailService;
use Illuminate\Http\Request;
use App\Models\Usuario;
use App\Repositories\Redis\CodeValidationRedis;
use App\Http\Services\JwtService;
use App\Http\Services\ValidationCodeService;
use App\Http\Services\ValidateCountryService;
use App\Models\UsuariosAdicionales;
use App\Http\Services\UserService;
use App\Http\Services\ActivityService;
use App\Http\Services\PuntoDeVentaService;

class RegisterController extends Controller
{

    /**
     * User Register.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function register(Request $request)
    {
        $validate = $this->validation($request);
        
        if(!isset($validate['code'])) {
            if(!isset($request->discount))
            {
                $user_service = new UserService();
                $user_create = $user_service->create($request);
    
                if(isset($user_create->IDUsuario))
                {
                    $body = ['code' => 'user_created', 'message' => 'User created.', 'id'=>$user_create->IDUsuario];
                    $http_code =  201;
                } else {
                    $body = $user_create; 
                    $http_code = 400;
                }
            } else {
                $body = ['code'=>'discount_invalid','message'=> 'Can\'t set discount.'];
                $http_code = 400;
            }
        } else {
            $body = $validate;
            $http_code = 400;
        }
        
        return response()->json($body, $http_code);
    }

    /**
     * User Register Private
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function registerPrivate(Request $request)
    {
       
        $request->merge([
            'meet_us_by' => 'Recomendacion',
            'activity'   => 'Vendo productos y servicios'
        ]);

        if(isset($request->cuit))
        {
            if(!isset($request->discount))
            {
                    
                if(isset($request->punto) || (isset($request->punto) && is_numeric($request->punto)))
                {
                    $validate = $this->validation($request);
                
                    if(!isset($validate['code'])) {
                        $user_service = new UserService();
                        $user_create = $user_service->create($request, true);
                        
                        if(isset($user_create->IDUsuario))
                        {
                            if($request->punto > 1)
                            {
                                $punto_service = new PuntoDeVentaService($request->country, $user_create->IDUsuario);
                                $punto_service->createFromRegister($request->punto);
                            }
            
                            if($request->promotion_code == 'BILYT.TREGGO')
                            {
                                $user_create->update([
                                    'InfoCantEmpleados' => '1-9 empleados',
                                    'InfoSector' => 'Gastronomía'
                                ]);
                            } else {
                                $user_create->update([
                                    'InfoCantEmpleados' => '1-9 empleados',
                                    'InfoSector' => 'Otro'
                                ]);
                            }
                            $body = ['code' => 'user_created', 'message' => 'User created.', 'id'=>$user_create->IDUsuario];
                            $http_code = 201;
                        } else {
                            $body = $user_create;
                            $http_code = 400;
                        }
                    } else {
                        $body = $validate;
                        $http_code = 400;
                    }
    
                } else {
                    $body = ['code'=>'punto_empty_error','message'=> 'Punto field is missing or invalid.'];
                    $http_code = 400;
                }

            } else {
                $body = ['code'=>'discount_invalid','message'=> 'Can\'t set discount.'];
                $http_code = 400;
            }
        } else {
            $body = ['code'=>'cuit_empty_error','message'=> 'CUIT field is required.'];
            $http_code =  400;
        }

        return response()->json($body, $http_code);
    }

    /**
     * User Register Santander
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function registerSantander(Request $request)
    {
        if(isset($request->discount))
        {
            $validate = $this->validation($request);
        
            if(isset($validate['code'])) {
                $body = $validate;
                $http_code = 400;
            }

            $user_service = new UserService();
            $user_create = $user_service->create($request);
            
            if(isset($user_create->IDUsuario))
            {
                $body = ['code' => 'user_created', 'message' => 'User created.', 'id'=>$user_create->IDUsuario];
                $http_code = 201;
            } else {
                $body = $user_create;
                $http_code = 400;
            }
        } else {
            $body = ['code'=>'discount_empty_error','message'=> 'Discount field is required.'];
            $http_code = 400;
        }

        return response()->json($body, $http_code);
    }

    /**
     * User Register Descuento
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function registerDescuento(Request $request)
    {
        if(isset($request->discount))
        {
            $validate = $this->validation($request);
        
            if(isset($validate['code'])) {
                $body = $validate;
                $http_code = 400;
            }

            $user_service = new UserService();
            $user_create = $user_service->create($request);
            
            if(isset($user_create->IDUsuario))
            {
                $body = ['code' => 'user_created', 'message' => 'User created.', 'id'=>$user_create->IDUsuario];
                $http_code = 201;
            } else {
                $body = $user_create;
                $http_code = 400;
            }
        } else {
            $body = ['code'=>'discount_empty_error','message'=> 'Discount field is required.'];
            $http_code = 400;
        }

        return response()->json($body, $http_code);
    }
    

    public function sendActivationCode(Request $request)
    {
        $jwt_service = $this->mockJwtService();

        $body = [];
        $http_code = 200;

        if(is_null($request->header('Authorization')))
        {
            $body = ['code'=>'jwt_invalid','message'=>'Invalid jwt'];
            $http_code = 401;
        } else {
            $jwt_decode  = $jwt_service->decode($request->header('Authorization'));

            if(!is_null($jwt_decode) && isset($jwt_decode->userId) && isset($jwt_decode->country))
            {
                $country = config('countries.name')[$jwt_decode->country];

                $user = Usuario::on($jwt_decode->country)->where('Email', $jwt_decode->email)->where('Pais', $country)->first();

                if(!$user)
                {
                    $user = UsuariosAdicionales::on($jwt_decode->country)->where('Email', $jwt_decode->email)->first();
                }

                if($user) {
                    //El usuario no figura no esta registrado en usuarioconfirmacion (hay casos pasados en los que sucede)
                    if(is_null($user->usuarioconfirmacion) || $user->usuarioconfirmacion->Confirmacion)
                    {
                        $body = ['code'=>'email_verified','message'=>'Previously verified email'];
                        $http_code = 400;
                    } else {
                        $user_service = new UserService();
                        $confirmation_attemps = $user_service->validateDailyAttemps($user);

                        if($confirmation_attemps)
                        {
                            $validationCodeServiceObj = $this->mockValidationCodeService($jwt_decode->userId, $jwt_decode->country);
                            $code = $validationCodeServiceObj->generateEmailVerificationCode();

                            if (!is_null($code)){
                                $actual_attemps = $user->usuarioconfirmacion->Intentos;
                                $confirmation_send_date = $user->usuarioconfirmacion->FechaEnvio;

                                $user->usuarioconfirmacion->update([
                                    'FechaEnvio' => date('Y-m-d H:i:s'),
                                    'Intentos' => (is_null($confirmation_send_date)) ? 0 : $actual_attemps + 1
                                ]);

                                $validationCodeServiceObj->sendConfirmationEmail($user->Email, (json_decode($code))->code);
                                $http_code = 200;
                            } else {
                                $body = ['code'=>'code_no_generated','message'=>'You must to send a new verification code.'];
                                $http_code = 400;
                            }
                        } else {
                            $body = ['code'=>'attemps_exceed','message'=>'Max attemps exceed.'];
                            $http_code = 400;
                        }

                    }
                } else {
                    $body = ['code'=>'email_invalid','message'=>'Email not registered'];
                    $http_code = 404;
                }
            } else {
                $body = ['code'=>'jwt_invalid','message'=>'Invalid jwt.'];
                $http_code = 401;
            }
        }
        
        return response()->json($body, $http_code);
    }

    /**
     * Register Fields Validation.
     * TODO: Esto deberiamos meterlo en una clase Request.
     * @param  \Illuminate\Http\Request  $request
     * @return array ['code' => (string), 'message' => (string)]
     */
    public function validation(Request $request)
    {   
        if(!is_null($request->input('meet_us_by')))
        {
            if(!in_array($request->meet_us_by, config('fillable.meet_us_by')))
            {
                return ['code'=>'meet_us_by_invalid','message'=> 'Invalid value for meet us by.'];
            }
        }

        if(!is_null($request->activity))
        {
            $activity_service = new ActivityService();
            if(!$activity_service->is_valid($request->activity))
            {
                return ['code' => 'activity_error', 'message' => 'Activity: ' . $request->activity . ' is not valid.']; 
            }
        }
        
        if(is_null($request->input('country')))
        {
            return  ['code'=>'country_empty_error','message'=> 'Country field is required'];
        } else {
            if(!ValidateCountryService::validate($request->input('country'))) {
                return ['code' => 'country_error', 'message' => 'Country: ' . $request->input('country') . ' is not valid.'];
            }
        }


        if(is_null($request->input('name')))
        {
             return ['code'=>'name_empty_error','message'=> 'Name field is required.'];
        } else {
            if(strlen($request->input('name')) > 255 || !is_string($request->input('name')))
            {
                return ['code' => 'name_len', 'message' => 'Name maxlen exceed or invalid type.'];
            }
        }


        if(is_null($request->input('email')))
        {
             return ['code'=>'email_empty_error','message'=> 'email field is required.'];
        }else
        {
            if(!filter_var($request->input('email'),FILTER_VALIDATE_EMAIL)){
                return ['code'=>'email_format','message'=> 'Invalid email format.'];
            }

            $email_service = new EmailService($request->input('email'));

            if(!$email_service->isValid())
            {
                return ['code'=>'email_invalid','message'=> 'Invalid email.'];
            }
        }


        if(is_null($request->input('password')) || $request->input('password') == '')
        {
            return ['code'=>'password_empty_error','message'=> 'Password field is required.'];
        } else {
            $password_len = mb_strlen($request->input('password'), 'UTF-8');

            if($password_len < 8 || $password_len > 255){
                return [ 'code'=>'password_length', 'message'=> 'Password must be between 8 and 255 characters.'];
            }

            $regex = '/^(?=.*\d)(?=.*[ña-Ñz])(?=.*[ÑA-Z])(?=.*[ña-zÑA-Z]).{8,255}$/';
            if(!preg_match($regex, $request->input('password'))  || strpos($request->input('password'), '+') != false) {
                return ['code'=>'password_wrong_policy','message'=> 'The password must contain at least 8 characters. At least one number. At least an upper letter. At least lower letter'];
            }
        }

        
        if(is_null($request->input('phone')) || ($request->input('phone') == '')) {
            return ['code'=>'phone_empty_error','message'=> 'Phone field is required'];
        } else {

            $phone_msj_error = ['code'=>'phone_wrong_format','message'=> 'Phone wrong format'];
            
            if ($request->country == "cl" || $request->country == "Chile") {
                if (!(strlen($request->phone) >= 11 && strlen($request->phone) <= 12)) {
                    return $phone_msj_error;
                }
            }
            
            if ($request->country == "uy" || $request->country == "Uruguay") {
                if (strlen($request->phone) != 11) {
                    return $phone_msj_error;
                }
            }
            
        }
        
        /*elseif ($request->country == "cl" || $request->country == "uy") 
        {            
            if (strlen($request->phone) != 11 ) {
                return ['code'=>'phone_wrong_format','message'=> 'Phone wrong format'];
            }
        }*/
        
        /*else {
            $phone_country = $request->input('country');

            if(!preg_match(config('countries.phone_regex')[$phone_country], $request->input('phone')) || strlen($request->input('phone')) > 21) {
                return ['code'=>'phone_invalid_format','message'=> 'Invalid phone number.'];
            }
        }*/

        if(is_null($request->input('terms_accepted')) || $request->input('terms_accepted') == '')
        {
            return ['code'=>'terms_accepted_empty_error','message'=> 'Terms Accepted field is required'];
        }elseif(!is_bool($request->input('terms_accepted')))
        {
            return ['code'=>'terms_accepted_boolean_error','message'=> 'Terms Accepted field must be a boolean type'];
        }

        if(
            !is_null($request->input('promotion_code')) 
            && $request->input('promotion_code') != '')

        {
            if(!is_string($request->input('promotion_code')) && $request->input('promotion_code') > 255)
            {
                return ['code'=>'promotion_code_error','message'=> 'Invalid promotion_code format.'];
            }
        }

        return [];
    }

    /**
     * Email registered.
     *
     * @param  string  $email
     * @return bool $exists
     */
    public function mailRegistered(string $email, string $db_country)
    {   
        $user = Usuario::on($db_country)->where('Email', $email)->first();

        if(!$user){
            $user = UsuariosAdicionales::on($db_country)->where('Email', $email)->first();
        }

        return $user ? true : false;
    }

    /**
     * Returns random code (six-digits)
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function getValidationCode(Request $request)
    {   
        if ($_ENV['APP_ENV'] !== "local") {
            return response(null, 404);
        }

        if(is_null($request->input('id')) || !is_numeric($request->input('id'))) {
            return  [ 'code'=>'user_id','message'=> 'The user id is mandatory and must be int.'];
        }

        if(is_null($request->input('country')) || !is_string($request->input('country'))) {
            return  ['code'=>'country_code','message'=> 'The country is mandatory and must be string.'];
        } else {
            if(!in_array($request->input('country'), config('app.countries'))) {
                return  ['code'=>'country_invalid','message'=> 'The country: ' . $request->input('country') . ' is not valid.'];
            }
        }

        $user_id = $request->input('id');
        $country = $request->input('country');

        $code_validation = new CodeValidationRedis($user_id, $country);

        $code = $code_validation->getCode();

        if (empty($code)) {
            return response(null, 404);
        }

        return response($code);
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
