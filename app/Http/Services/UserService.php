<?php

namespace App\Http\Services;

use Illuminate\Support\Facades\DB;
use App\Models\Usuario;
use App\Models\UsuariosAdicionales;
use Illuminate\Http\Request;
use App\Models\UsuarioView;
use App\Repositories\Mssql\PlanesPagosRepository;
use App\Repositories\Mssql\PuntosDeVentaRepository;
use App\Repositories\Mssql\MonedasRepository;
use App\Repositories\Mssql\BancosRepository;
use App\Repositories\Mssql\CajasRepository;
use App\Repositories\Mssql\InventariosRepository;
use App\Repositories\Mssql\CategoriasRepository;
use App\Repositories\Mssql\CondicionesVentaRepository;
use App\Repositories\Mssql\UsuariosConfirmacionRepository;
use App\Repositories\Mssql\ConfiguracionUsuarioRepository;
use Illuminate\Support\Str;
use App\Repositories\Mssql\UsuariosRepository;

class UserService
{
    public function create(Request $request, $privado = false)
    {
        $dbCountry = in_array($request->country, array_keys(config('countries.name_reverse'))) ? config('countries.name_reverse')[$request->country] : $request->country; 
        
        if($this->mailExists($request->email, $dbCountry))
        {
            return ['code'=>'email_exists','message'=>'An account with that email, already exists.'];
        }

        $country = config('countries.name')[$dbCountry];
        
        $provincia_id = is_null($request->input('provincia')) ? 2 : $request->input('provincia');
        $city_id = is_null($request->input('city')) ? 5003 : $request->input('city');
        $jurisdiccion_id = $provincia_id;
        $telefono = !is_null($request->input('phone')) ? $request->input('phone') : '';

        $activity = $request->activity;
        
        $activity_service = new ActivityService();

        $debito_automatico = ($privado) ? 1 : 0;

        $es_contador = $activity_service->es_contador($request->activity) ? 1 : 0;
        $usa_plan_corporativo = ($es_contador) ? 1 : 0;

        $plan_end_date =  date('Y-m-d', strtotime(date('Y-m-d H:i:s') . ' + 8 days'));

        $usa_prod = 0;
        $factura_electronica = 0;
        
        if($privado && $request->promotion_code == 'BILYT.TREGGO')
        {
            $usa_prod = 1;
            $factura_electronica = 1;
        }
        
        $plan_id = 6;

        if($privado) {
            $plan_end_date = date('Y-m-d', strtotime(date('Y-m-d H:i:s') . ' + 30 years'));

            switch ($request->promotion_code)
            {
                case "RTAPI":
                    $plan_id = 2;
                    break;
                case "BILYT.TREGGO":
                case "PDSAPI":
                case "POPAPI":
                case "PDSAPP":
                case "POPAPP":
                    $plan_id = 3;
                    break;
                case "PDSPRO":
                case "POPPRO":
                    $plan_id = 4;
                    break;
                case "PDSFULL":
                case "POPFULL":
                    $plan_id = 5;
                    break;
            }
        }

        if($request->input('promotion_code') == 'santander') {
            $plan_end_date =  date('Y-m-d', strtotime(date('Y-m-d H:i:s') . ' + 30 days'));
        }
        
        $discount = (isset($request->discount)) ? $request->discount : 0;
        
        $condicionIva = '';
        
        switch ($request->country){
            case 'cl':
                $condicionIva = 'EMPCL';
                break;
            case 'uy':
                $condicionIva = 'EMPUY';
                break;
            default:
                $condicionIva = 'MO';
        }

        try {
            $user = DB::transaction(function() use(
                $request, $country, $provincia_id, $city_id, $plan_end_date, $jurisdiccion_id, $telefono, $usa_plan_corporativo, $es_contador, $debito_automatico, $usa_prod,
                $factura_electronica, $plan_id, $privado, $discount, $activity, $condicionIva, $dbCountry
            ) {
                $user = Usuario::on($dbCountry)->create([
                    'Pais'         => $country,
                    'RazonSocial'  => $request->input('name'),
                    'Email'        => $request->input('email'),
                    'CondicionIva' => $condicionIva,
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
                    'IDPlan' => $plan_id,
                    'Activo' => 1,
                    'Actividad' => $activity,
                    'TieneFacturaElectronica' => $factura_electronica,
                    'TemplateFc'       => "default",
                    'CorreoPortal'     => '',
                    'PortalClientes'   => '',
                    'SetupRealizado'   => 0,
                    'UsaProd'          => $usa_prod,
                    'IDProvincia'      => $provincia_id, // Qué se manda por defecto en el registro original?
                    'IDCiudad'         => $city_id, //SIN IDENTIFICAR (tal cual esta en la v1 .net)
                    'IDJurisdiccion'   => $jurisdiccion_id,
                    'FechaFinPlan'     => $plan_end_date,
                    'UsaFechaFinPlan'  => 1,
                    'CantidadEmpresas' => ($request->country == 'cl' || $request->country == 'Chile') ? 0 : 2,
                    'ApiKey' => str_replace('-', '', Str::uuid()),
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
                    'PorcentajeDescuento'   => $discount,
                    'MostrarBonificacionFc' => 1,
                    'IDRedondeo' => 1,
                    'MostrarProductosEnRemito' => 0,
                    'EmailFrom'=> 0,
                    'VenderSinStock' => 1,
                    'EmailStock' => '',
                    'TieneDebitoAutomatico' => $debito_automatico,
                    'UsaDivNegocio' => 0,
                    'EsCustom' => 0,
                    'PermitirPedidos' => 0
                ]);

                $plan_pago = new PlanesPagosRepository($user->IDUsuario, $dbCountry);
                $plan_pago->createInitial();
                
                $punto_venta = new PuntosDeVentaRepository($user->IDUsuario, $dbCountry);
                $punto_venta = $punto_venta->createInitial();
   
                $moneda = new MonedasRepository($user->IDUsuario, $dbCountry);
                $moneda = $moneda->createInitial();

                $banco = new BancosRepository($user->IDUsuario, $dbCountry);
                $banco->createInitial($moneda->IDMoneda);

                $caja = new CajasRepository($user->IDUsuario, $dbCountry);
                $caja = $caja->create($moneda->IDMoneda);

                $inventario = new InventariosRepository($user->IDUsuario, $punto_venta->IDPuntoVenta, $dbCountry);
                $inventario->create($provincia_id, $city_id, $telefono);

                $categorias = new CategoriasRepository($user->IDUsuario, $dbCountry);
                $categorias->createInitial();

                $condiciones_venta = new CondicionesVentaRepository($user->IDUsuario, $dbCountry);
                $condiciones_venta->createInitial($caja->IDCaja);

                if ($request->country == "cl" || $request->country == 'Chile')
                {

                    $userConfig     = new ConfiguracionUsuarioRepository( $user->IDUsuario, $dbCountry);

                    $userConfig->createAmountDecimals(0);
                    $userConfig->createStockDecimals(0);
                }

                if($es_contador)
                {
                    DB::connection($dbCountry)->statement('exec ConfigurarPlanCorporativo ' . $user->IDUsuario);

                    $bancos = $user->bancos;
                    $banco_plan_cuenta_service = new BancoPlanDeCuentaService();
                    foreach($bancos as $banco)
                    {
                        $banco_plan_cuenta_service->createDefaultCorporativo($banco);
                    }
    
                    $caja_plan_cuenta_service = new CajaPlanDeCuentaService();
                    $caja_plan_cuenta_service->createDefaultCorporativo($caja);
                }

                DB::connection($dbCountry)->statement('exec Dashboard_InicializarDashboards ' . $user->IDUsuario);
                $rubro_service = new RubroService($dbCountry, $user->IDUsuario);
                $rubro_service->createInitial();

                $usuario_confirmacion = new UsuariosConfirmacionRepository($user->IDUsuario, $dbCountry);
                $usuario_confirmacion->createInitial();

                if($privado && $request->promotion_code == 'BILYT.TREGGO')
                {
                    if($request->promotion_code == 'BILYT.TREGGO')
                    {
                        $persona_service = new PersonaService($dbCountry, $user->IDUsuario);
                        $persona_service->createBilytTreggo();    
                    }

                    $email_service = new EmailService($_ENV['EMAIL_SUPPORT']);
                    $subject = "[Contabilium] Habilitar FE " . $request->cuit . " ID #" . $user->IDUsuario . " " . $request->promotion_code;
                    $message = 'Nueva alta reseller. Habilitar FE';
                    $email_service->sendNewResellerNotification($subject, $message);
                    
                }

                return $user;
            });
        } catch(\Exception $e) {
            return ['code'=>'database_error','message'=> 'Error creating user in database'];
        }

        return $user;
    }

    public function getUserById(string $dbCountry, $userId, $isAdditional)
    {   
        if($isAdditional)
        {
            $user = UsuariosAdicionales::on($dbCountry)->where('IDUsuarioAdicional', $userId)->first();
        } else {
            $user = Usuario::on($dbCountry)->where('IDUsuario', $userId)->first();
        }
        return $user;
    }


    public function getUserByIdEmail(int $user_id, string $database_country, $email)
    {   

        $country = config('countries.name')[$database_country];
        
        $user = Usuario::on($database_country)->where('IDUsuario', $user_id)->where('Email', $email)->first();

        if(!$user){
            $user = UsuariosAdicionales::on($database_country)->where('IDUsuario', $user_id)->where('Email', $email)->first();
            if($user) {
                $parent_user = Usuario::on($database_country)->where('IDUsuario', $user->IDUsuario)->where("Pais", $country)->first();
                if(!$parent_user)
                {
                    return false;
                }
                $user->Pais = $country;
            }
        }

        return $user;
    }

    public function getUserByEmail(string $email, string $db_country)
    {
        
        $user = Usuario::on($db_country)->where('Email', $email)->where('Activo', 1)->first();

        if(!$user){
            $user = UsuariosAdicionales::on($db_country)->where('Email', $email)->where('Activo', 1)->first();
            if(!$user) {
                return false;
            }
            //El usuarioadicional no tiene campo Pais, se lo agrego.
            $user->Pais = config('countries.name')[$db_country];
            //$user->IDUsuario = $user->IDUsuarioAdicional;
        }

        return $user;
    }

    public function getUserView(string $db_country, string $email)
    {
        return UsuarioView::on($db_country)->where('Email', $email)->where('Activo', 1)->first();
    }

    public function getUser(string $db_country, string $email)
    {
        $country = config('countries.name')[$db_country];
        
        return Usuario::on($db_country)->where('Email', $email)->where("Pais", $country)->first();
    }

    public function getLoginAttemps(string $db_country, UsuarioView $user) : int
    {
        if($user->IDUsuarioAdicional != 0)
        {
            return UsuariosAdicionales::on($db_country)->where('IDUsuarioAdicional', $user->IDUsuarioAdicional)->first()->CantIntentos;
        } else {
            return Usuario::on($db_country)->where('IDUsuario', $user->IDUsuario)->first()->CantIntentos;
        }
    }

    public function setLoginAttemps(string $database_country, $user, $amount)
    {   
        if($user->IDUsuarioAdicional == 0)
        {
            $user = Usuario::on($database_country)->where('IDUsuario', $user->IDUsuario)->first();
        } else {
            $user = UsuariosAdicionales::on($database_country)->where('IDUsuarioAdicional', $user->IDUsuarioAdicional)->first();
        }

        $attemps = $user->CantIntentos + $amount;
        return $user->update(['CantIntentos' => $attemps]);
    }

    public function block(string $database_country, $user)
    {
        if($user->IDUsuarioAdicional != 0)
        {
            return UsuariosAdicionales::on($database_country)->where('IDUsuarioAdicional', $user->IDUsuarioAdicional)->update([
                'EstaBloqueado' => 1
            ]);
        } else {
            return Usuario::on($database_country)->where('IDUsuario', $user->IDUsuario)->update([
                'EstaBloqueado' => 1
            ]);
        }
    }

    public function checkAndBlock(string $database_country, $user)
    {
        $this->setLoginAttemps($database_country, $user, 1);
        if($this->getLoginAttemps($database_country, $user) == 3){
            $this->block($database_country, $user);
            $isBlocked = true;
        } else {
            $isBlocked = false;
        }

        return $isBlocked;
    }
    
    public function isActive(UsuarioView $user)
    {
        return (int) $user->Activo;
    }

    public function isBlocked($user)
    {
        return $user->EstaBloqueado;
    }

    public function unlockUser(string $database_country, $user)
    {
        if($user->IDUsuarioAdicional != 0)
        {
            return UsuariosAdicionales::on($database_country)->where('IDUsuarioAdicional', $user->IDUsuarioAdicional)->update([
                'CantIntentos' => 0,
                'EstaBloqueado' => 0
            ]);
        } else {
            return Usuario::on($database_country)->where('IDUsuario', $user->IDUsuario)->update([
                'CantIntentos' => 0,
                'EstaBloqueado' => 0
            ]);
        }
    }

    public function getParent(string $database_country, $user)
    {
        return Usuario::on($database_country)->where('IDUsuario', $user->IDUsuarioPadre)->first();
    }

    public function mailValidated($dbCountry, $userId, $isAdditional)
    {   
        if($isAdditional)
        {
            return true;
        }

        $user = Usuario::on($dbCountry)->where('IDUsuario', $userId)->first();

        
        return isset($user->usuarioconfirmacion) ? $user->usuarioconfirmacion->Confirmacion : true;
    }


    public function mailExists(string $email, string $db_country)
    {   
        if(!in_array($db_country, config('app.countries')))
        {
            $db_country = config('countries.name_reverse')[$db_country];
        }
        
        $user = Usuario::on($db_country)->where('Email', $email)->first();

        if(!$user){
            $user = UsuariosAdicionales::on($db_country)->where('Email', $email)->first();
        }

        return $user ? true : false;
    }


    public function validateDailyAttemps($user)
    {

        $user_confirmation = $user->usuarioconfirmacion;
        $confirmation_send_date = $user->usuarioconfirmacion->FechaEnvio;
        $attemps = $user->usuarioconfirmacion->Intentos;

        if (strtotime($confirmation_send_date) > strtotime(-$_ENV['EMAIL_CODE_VALIDITY_TIME'] . ' hours', strtotime(date('Y-m-d H:i:s'))))
        {
            if ((int) $attemps < $_ENV['RETRIES_CONFIRMATION'])
            {
                $validation = true;
            }
            else
            {
                $validation = false;
            }
        } else {
            $user_confirmation->update(['Intentos' => 0]);
            $validation = true;
        }


        return $validation;
    }

    public function setLastLogin(string $dbCountry, $user)
    {
        if ($user->IDUsuarioAdicional == 0) {
            $userRepository = new UsuariosRepository( (int) $user->IDUsuario, (string) $dbCountry);
            return $userRepository->setLastLogin();
        } 
    }

}
