<?php

namespace App\Http\Controllers;

use App\Http\Services\EmailService;
use Illuminate\Http\Request;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use App\Repositories\Redis\CodeValidationRedis; //el spacename de esta clase no es el correcto.
use App\Http\Services\JwtService;
use App\Http\Services\ValidationCodeService;
use App\Http\Services\ValidateCountryService;
use App\Http\Services\RequestLogService;
use App\Repositories\Mssql\PlanesPagosRepository;
use App\Repositories\Mssql\PuntosDeVentaRepository;
use App\Repositories\Mssql\BancosRepository;
use App\Repositories\Mssql\MonedasRepository;
use App\Repositories\Mssql\CajasRepository;
use App\Repositories\Mssql\InventariosRepository;
use App\Models\UsuariosAdicionales;
use App\Http\Services\UserService;
use App\Repositories\Mssql\CategoriasRepository;
use App\Repositories\Mssql\UsuariosConfirmacionRepository;
use App\Repositories\Mssql\CondicionesVentaRepository;
use App\Http\Services\ActivityService;
use App\Http\Services\BancoPlanDeCuentaService;
use App\Http\Services\CajaPlanDeCuentaService;
use App\Http\Services\RubroService;

class RegisterController extends Controller
{
    private string $pais;
    private RequestLogService $request_log; 

    public function __construct()
    {
        $this->request_log = new RequestLogService('RegisterController');
    }

    /**
     * User Register.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function register(Request $request)
    {
        $user_service = new UserService();
        $this->request_log->log('/register', $request);

        $validate = $this->validation($request);
        
        if(isset($validate['code'])) {
            return response()->json($validate,400);
        }

        if($user_service->mailExists($request->input('email'), $request->input('country')))
        {
            return response()->json(['code'=>'email_exists','message'=>'An account with that email, already exists.'], 400);
        }

        $id_user = $this->createUser($request);

        if(!$id_user || !is_numeric($id_user))
        {
            return response()->json(['code'=>'database_error','message'=>'Error creating user in database'], 400);
        }

        $usuario_confirmacion = new UsuariosConfirmacionRepository($id_user, $request->input('country'));
        $usuario_confirmacion->createInitial();

        return response()->json(['code' => 'user_created', 'message' => 'User created.', 'id'=>$id_user], 201);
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
        if(is_null($request->input('meet_us_by')))
        {
            return ['code'=>'meet_us_by_empty_error','message'=> 'Meet us by field is required'];
        } else {
            if(!in_array($request->input('meet_us_by'), config('fillable.meet_us_by')))
            {
                return ['code'=>'meet_us_by_invalid','message'=> 'Invalid value for meet us by.'];
            }
        }

        if(is_null($request->activity))
        {
            return ['code'=>'activity_empty_error','message'=> 'Activity field is required'];
        } else {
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

            $regex = '/^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[a-zA-Z]).{8,255}$/';
            if(!preg_match($regex, $request->input('password'))  || strpos($request->input('password'), '+') != false) {
                return ['code'=>'password_wrong_policy','message'=> 'The password must contain at least 8 characters. At least one number. At least an upper letter. At least lower letter'];
            }
        }

        
        if(is_null($request->input('phone')) || ($request->input('phone') == ''))
        {
            return ['code'=>'phone_empty_error','message'=> 'Phone field is required'];
        } 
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

        $this->request_log->log('/get_validation_code', $request);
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


    /**
     * Create User in DataBase
     *
     * @param  \Illuminate\Http\Request  $request
     * @return int $IDUsuario
     */
    public function createUser(Request $request)
    {   
        $country = config('countries.name')[$request->input('country')];
        
        $provincia_id = is_null($request->input('provincia')) ? 2 : $request->input('provincia');
        $city_id = is_null($request->input('city')) ? 5003 : $request->input('city');
        $jurisdiccion_id = $provincia_id;
        $telefono = !is_null($request->input('phone')) ? $request->input('phone') : '';
        
        $activity_service = new ActivityService();

        $es_contador = $activity_service->es_contador($request->activity) ? 1 : 0;
        $usa_plan_corporativo = ($es_contador) ? 1 : 0;

        $plan_end_date =  date('Y-m-d', strtotime(date('Y-m-d H:i:s') . ' + 8 days'));
        if($request->input('promotion_code') == 'santander') {
            $plan_end_date =  date('Y-m-d', strtotime(date('Y-m-d H:i:s') . ' + 30 days'));
        }

        try {
            $user = DB::transaction(function() use($request, $country, $provincia_id, $city_id, $plan_end_date, $jurisdiccion_id, $telefono, $usa_plan_corporativo, $es_contador) {
                $user = Usuario::on($request->input('country'))->create([
                    'Pais'         => $country,
                    'RazonSocial'  => $request->input('name'),
                    'Email'        => $request->input('email'),
                    'CondicionIva' => 'MO',
                    'Pwd'         => $request->input('password'),
                    'Telefono'    => $telefono,
                    'InfoComoNosConociste' => $request->input('meet_us_by'),
                    'CodigoPromo' => $request->input('promotion_code'),
                    'FechaAlta'  => date('Y-m-d H:i:s'),
                    'Personeria' => !is_null($request->input('personeria')) ? $request->input('personeria') : '', //F por defecto?
                    'FechaUltLogin' => date('Y-m-d H:i:s'),
                    'CUIT'          => '',
                    'Domicilio'     => '',
                    'CodigoPostal'  => '',
                    'EmailAlertas'   => $request->input('email'),
                    'Theme'  => "default",
                    'IDPlan' => 4, // 1 (individual) por defecto?
                    'Activo' => 1,
                    'TieneFacturaElectronica' => 0,
                    'TemplateFc'       => "default",
                    'CorreoPortal'     => '',
                    'PortalClientes'   => '',
                    'SetupRealizado'   => 0,
                    'UsaProd'          => 0,
                    'IDProvincia'      => $provincia_id, // Qué se manda por defecto en el registro original?
                    'IDCiudad'         => $city_id, //SIN IDENTIFICAR (tal cual esta en la v1 .net)
                    'IDJurisdiccion'   => $jurisdiccion_id,
                    'FechaFinPlan'     => $plan_end_date,
                    'UsaFechaFinPlan'  => 1,
                    'CantidadEmpresas' => 1,
                    'EsAgentePercepcionIVA' => 0,
                    'EsAgentePercepcionIIBB' => 0,
                    'EsAgenteRetencion' => 0,
                    'ExentoIIBB' => 0,
                    'UsaPrecioFinalConIVA' => 0,
                    'CantidadDecimales' => 2,
                    'EstaBloqueado' => '',
                    'CantIntentos'  => '',
                    'EnvioAutomaticoComprobante' => 0,
                    'EnvioAutomaticoRecibo' => 0,
                    'UsaPlanCorporativo'    => '',
                    'EsContador'            => 0,
                    'UsaPlanCorporativo'    => $usa_plan_corporativo,
                    'PorcentajeDescuento'   => 0,
                    'MostrarBonificacionFc' => 1,
                    'IDRedondeo' => 1,
                    'MostrarProductosEnRemito' => 0,
                    'EmailFrom'=> 0,
                    'VenderSinStock' => 1,
                    'EmailStock' => '',
                    'TieneDebitoAutomatico' => 0,
                    'UsaDivNegocio' => 0,
                    'EsCustom' => 0,
                    'PermitirPedidos' => 0
                ]);

                $plan_pago = new PlanesPagosRepository($user->IDUsuario, $request->input('country'));
                $plan_pago->create();

                $punto_venta = new PuntosDeVentaRepository($user->IDUsuario, $request->input('country'));
                $punto_venta = $punto_venta->create();
   
                $moneda = new MonedasRepository($user->IDUsuario, $request->input('country'));
                $moneda = $moneda->create();

                $banco = new BancosRepository($user->IDUsuario, $request->input('country'));
                $banco->createInitial($moneda->IDMoneda);

                $caja = new CajasRepository($user->IDUsuario, $request->input('country'));
                $caja = $caja->create($moneda->IDMoneda);

                $inventario = new InventariosRepository($user->IDUsuario, $punto_venta->IDPuntoVenta, $request->input('country'));
                $inventario->create($provincia_id, $city_id, $telefono);

                $categorias = new CategoriasRepository($user->IDUsuario,$request->input('country'));
                $categorias->createDefaultCategories();

                $condiciones_venta = new CondicionesVentaRepository($user->IDUsuario,$request->input('country'));
                $condiciones_venta->createDefault($caja->IDCaja);

                if($es_contador)
                {
                    DB::connection($request->country)->statement('exec ConfigurarPlanCorporativo ' . $user->IDUsuario);

                    $bancos = $user->bancos;
                    $banco_plan_cuenta_service = new BancoPlanDeCuentaService();
                    foreach($bancos as $banco)
                    {
                        $banco_plan_cuenta_service->createDefaultCorporativo($banco);
                    }
    
                    $caja_plan_cuenta_service = new CajaPlanDeCuentaService();
                    $caja_plan_cuenta_service->createDefaultCorporativo($caja);
                }

                DB::connection($request->country)->statement('exec Dashboard_InicializarDashboards ' . $user->IDUsuario);
                $rubro_service = new RubroService($request->country, $user->IDUsuario);
                $rubro_service->createInitial();

                return $user;
            });
        } catch(\Exception $e) {
            return $e->getMessage();
        }

        return $user->IDUsuario;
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
