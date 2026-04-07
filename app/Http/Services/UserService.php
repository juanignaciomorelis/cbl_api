<?php

namespace App\Http\Services;

// Modelos
use App\Enums\Plans;
use App\Exceptions\ContabiliumException;
use App\Models\City;
use App\Models\ConfiguracionUsuario;
use App\Models\FormulariosRoles;
use App\Models\Permisos;
use App\Models\PermisosUsuariosAdicionales;
use App\Models\Province;
use App\Models\RolesPersonalizadosUsuariosAdicionales;
use App\Models\RolesUsuariosAdicionales;
use App\Models\TokenV2;
use App\Models\Usuario;
use App\Models\UsuariosAdicionales;
use App\Models\UsuariosEmpresa;
use App\Models\UsuarioView;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mongo\LimitationsMongoRepository;
use App\Repositories\Mssql\AdminTasksRepository;
use App\Repositories\Mssql\BancosRepository;
use App\Repositories\Mssql\CajasRepository;
use App\Repositories\Mssql\CajasUsuariosAdicionalesRepository;
use App\Repositories\Mssql\CategoriesRepository;
use App\Repositories\Mssql\CodigoPromocionRepository;
use App\Repositories\Mssql\CondicionesVentaRepository;
use App\Repositories\Mssql\ConfiguracionUsuarioRepository;
use App\Repositories\Mssql\CurrencyRepository;
use App\Repositories\Mssql\HeadingRepository;
use App\Repositories\Mssql\InventariosRepository;
use App\Repositories\Mssql\InventoriesAdditionalUsersRepository;
use App\Repositories\Mssql\MonedasRepository;
use App\Repositories\Mssql\PersonaRepository;
use App\Repositories\Mssql\PlanesPagosRepository;
use App\Repositories\Mssql\PuntosDeVentaRepository;
use App\Repositories\Mssql\SalePointsAdditionalUsersRepository;
use App\Repositories\Mssql\UserRepository;
use App\Repositories\Mssql\UsuarioAddinRepository;
use App\Repositories\Mssql\UsuarioEmpresaRepository;
use App\Repositories\Mssql\UsuariosAdicionalesRepository;
use App\Repositories\Mssql\UsuariosConfirmacionRepository;
use App\Repositories\Mssql\UsuariosRepository;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// Repositories MSSQL

// Repositories Mongo

// Servicios / Soportes

// Laravel Facades y Helpers

// Excepciones

class UserService
{
    const PLAN_INDIVIDUO    = 1;
    const PLAN_LITE         = 2;
    const PLAN_STANDARD     = 3;
    const PLAN_PRO          = 4;
    const PLAN_FULL         = 5;
    const PLAN_PRUEBA       = 6;
    const PLAN_CONTABLE     = 7;
    const PLAN_FREE         = 99;

    public function create(Request $request, $privado = false)
    {
        if($this->mailExists($request->email, $request->country))
        {
            return ['code'=>'email_exists','message'=>'An account with that email, already exists.'];
        }

        $country = config('countries.name')[$request->input('country')];

        $city_id = 5003;
        $provincia_id = 2;

        switch($request->country) {
            case 'cl':
                $provincia_id = 243;
                $city_id = 29816;
                break;
            case 'uy':
                $provincia_id = 206;
                $city_id = 29514;
                break;
            case 'py':
                $provincia_id = 285;
                $city_id = 29921;
                break;
            default:
                $provincia_id = 2;
                $city_id = 5003;
                break;
        }

        //$provincia_id = is_null($request->input('provincia')) ? 2 : $request->input('provincia');
        //$city_id = is_null($request->input('city')) ? 5003 : $request->input('city');
        $jurisdiccion_id = $provincia_id;
        $telefono = !is_null($request->input('phone')) ? $request->input('phone') : '';

        $activity = $request->activity;

        $activity_service = new ActivityService();

        $debito_automatico = ($privado) ? 1 : 0;

        $es_contador = $activity_service->es_contador($request->activity) ? 1 : 0;
        $usa_plan_corporativo = ($es_contador) ? 1 : 0;

        $plan_end_date =  date('Y-m-d', strtotime(date('Y-m-d H:i:s') . ' + 10 days'));

        $usa_prod = 0;
        $factura_electronica = 0;

        if($privado && $request->promotion_code == 'BILYT.TREGGO')
        {
            $usa_prod = 1;
            $factura_electronica = 1;
        }

        $promotionCode =
            [
                "PDSAPI",
                "POPAPI",
                "PDSAPP",
                "POPAPP"
            ];

        $plan_id = in_array($request->promotion_code, $promotionCode) ? SELF::PLAN_LITE : SELF::PLAN_PRUEBA;

        if($this->isFromLandingTelecom($request)) {
            $plan_id = SELF::PLAN_STANDARD;
            $plan_end_date = date('Y-m-d', strtotime(date('Y-m-d H:i:s') . ' + 30 years'));
        }

        if($privado) {
            $plan_end_date = date('Y-m-d', strtotime(date('Y-m-d H:i:s') . ' + 30 years'));

            switch ($request->promotion_code)
            {
                case "RTAPI":
                    $plan_id = SELF::PLAN_LITE;
                    break;
                case "BILYT.TREGGO":
                    $plan_id = SELF::PLAN_STANDARD;
                    break;
                case "PDSPRO":
                case "POPPRO":
                    $plan_id = SELF::PLAN_PRO;
                    break;
                case "PDSFULL":
                case "POPFULL":
                    $plan_id = SELF::PLAN_FULL;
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
            case 'py':
                $condicionIva = 'EMPPY';
                break;
            default:
                $condicionIva = 'MO';
        }

        $cuit = null;
        $address = null;
        $businessName = null;

        if($this->isFromLandingTelecom($request)){
            $cuit = isset($request->cuit) ? $request->cuit : '';
            $address = isset($request->fiscal_address) ? $request->fiscal_address : '';
            $businessName = isset($request->business_name) ? $request->business_name : '';
        }

        try {
            $user = DB::transaction(function() use(
                $request, $country, $provincia_id, $city_id, $plan_end_date, $jurisdiccion_id, $telefono, $usa_plan_corporativo, $es_contador, $debito_automatico, $usa_prod,
                $factura_electronica, $plan_id, $privado, $discount, $activity, $condicionIva, $cuit, $address, $businessName
            ) {
                $user = Usuario::on($request->input('country'))->create([
                    'Pais'         => $country,
                    'RazonSocial'  => !empty($businessName) ? $businessName : $request->input('name'),
                    'Email'        => $request->input('email'),
                    'CondicionIva' => $condicionIva,
                    'Pwd'         => $request->input('password'),
                    'Telefono'    => $telefono,
                    'InfoComoNosConociste' => $request->input('meet_us_by'),
                    'CodigoPromo' => $request->input('promotion_code'),
                    'FechaAlta'  => date('Y-m-d H:i:s'),
                    'Personeria' => !is_null($request->input('personeria')) ? $request->input('personeria') : '', //F por defecto?
                    'FechaUltLogin' => date('Y-m-d H:i:s'),
                    'CUIT'          => !empty($cuit) ? $cuit : '',
                    'Domicilio'     => !empty($address) ? $address : '',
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
                    'CantidadEmpresas' => ($request->country == 'cl') ? 0 : 2,
                    'ApiKey' => str_replace('-', '', Str::uuid()),
                    'EsAgentePercepcionIVA' => 0,
                    'EsAgentePercepcionIIBB' => 0,
                    'EsAgenteRetencion' => 0,
                    'ExentoIIBB' => 0,
                    'UsaPrecioFinalConIVA' => 0,
                    'CantidadDecimales' => ($request->input('country') == 'cl') ? 0 : 2,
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
                    'EmailFrom'=> $request->input('name'),
                    'VenderSinStock' => 1,
                    'EmailStock' => '',
                    'TieneDebitoAutomatico' => $debito_automatico,
                    'UsaDivNegocio' => 0,
                    'EsCustom' => 0,
                    'PermitirPedidos' => 0
                ]);

                $plan_pago = new PlanesPagosRepository($user->IDUsuario, $request->input('country'));
                $idPromotionCode = null;
                $paymentType = '-';

                if($this->isFromLandingTelecom($request)) {
                    $paymentType = 'Transferencia';
                    $promotionCodeRepository = new CodigoPromocionRepository($request->country, $user->IDUsuario);
                    $promotionCode = $promotionCodeRepository->getPromotioCode('TELECOM_AR');
                    if($promotionCode) {
                        $idPromotionCode = $promotionCode->IDCodigoPromocion;
                    }
                }

                $plan_pago->create($plan_id, $paymentType, $idPromotionCode, $plan_end_date);

                $punto_venta = new PuntosDeVentaRepository($user->IDUsuario, $request->input('country'));
                $sale_point = isset($request->sale_point) ? (int) $request->sale_point : 1;
                $punto_venta = $punto_venta = $punto_venta->create($sale_point, $address, null, true, true);

                //$punto_venta = $punto_venta->createInitial();

                $moneda = new MonedasRepository($user->IDUsuario, $request->input('country'));
                $moneda = $moneda->createInitial();

                $banco = new BancosRepository($user->IDUsuario, $request->input('country'));
                $banco->createInitial($moneda->IDMoneda);

                $caja = new CajasRepository($user->IDUsuario, $request->input('country'));
                $caja = $caja->create($moneda->IDMoneda);

                $inventario = new InventariosRepository($user->IDUsuario, $punto_venta->IDPuntoVenta, $request->input('country'));
                $inventario->create($provincia_id, $city_id, $telefono);

                $categorias = new CategoriesRepository($user->IDUsuario,$request->input('country'));
                $categorias->createInitial();

                $condiciones_venta = new CondicionesVentaRepository($user->IDUsuario,$request->input('country'));
                $condiciones_venta->createInitial($caja->IDCaja);

                if ($request->input('country') == "cl") {

                    $userConfig     = new ConfiguracionUsuarioRepository( $user->IDUsuario, $request->input('country'));

                    $userConfig->createAmountDecimals(0);
                    $userConfig->createStockDecimals(0);
                }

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

                $usuario_confirmacion = new UsuariosConfirmacionRepository($user->IDUsuario, $request->country);
                $usuario_confirmacion->createInitial();

                if($privado && $request->promotion_code == 'BILYT.TREGGO')
                {
                    if($request->promotion_code == 'BILYT.TREGGO')
                    {
                        $persona_service = new PersonaService($request->country, $user->IDUsuario, new PersonaRepository($request->country, $user->IDUsuario));
                        $persona_service->createBilytTreggo();
                    }

                    $email_service = new EmailService($_ENV['EMAIL_SUPPORT']);
                    $subject = "[Contabilium] Habilitar FE " . $request->cuit . " ID #" . $user->IDUsuario . " " . $request->promotion_code;
                    $message = 'Nueva alta reseller. Habilitar FE';
                    $email_service->sendNewResellerNotification($subject, $message);
                }

                if($this->isFromLandingTelecom($request)) {

                    $userAddin = new UsuarioAddinRepository($user->IDUsuario, $request->country);
                    //Addin posoff
                    $userAddin->setUserAddin(23);
                }


                if ( App::environment() != 'local' ) {
                    $hubSpotApi = new HubSpotApi;
                    $hubSpotApi->sendRegisterNotification($user, $request->input('promotion_code'));
                }

                return $user;
            });
        } catch(Exception $e) {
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

    public function getPermissions(int $user_id, $is_additional, string $db_country) {

        if ($is_additional)
            $user = UsuarioView::on($db_country)->where('IDUsuarioAdicional', $user_id)->first();
        else
            $user = UsuarioView::on($db_country)->where('IDUsuario', $user_id)->first();

        $permissions = new \stdClass();

        switch ($user->Tipo) {
            case "A":
                $permissions->roles = FormulariosRoles::on($db_country)->orderBy('IDRol', 'ASC')->get()->groupBy('IDRol')->map(fn($IDRol) => $IDRol->pluck('IDFormulario'))->sortByDesc('IDFormulario');
                $permissions->permissions = Permisos::on($db_country)->select('IDPermiso')->pluck('IDPermiso');
                break;
            case "B":
                $roles = RolesUsuariosAdicionales::on($db_country)->select('IDRol')->where('IDUsuarioAdicional', $user_id)->pluck('IDRol');
                $permissions->roles = FormulariosRoles::on($db_country)->whereIn('IDRol', $roles)->get()->groupBy('IDRol')->map(fn($IDRol) => $IDRol->pluck('IDFormulario'))->sortByDesc('IDFormulario');
                $permissions->permissions = PermisosUsuariosAdicionales::on($db_country)->select('IDPermiso')->where('IDUsuarioAdicional', $user_id)->pluck('IDPermiso');
                break;
            case "C":
                $permissions->roles = RolesPersonalizadosUsuariosAdicionales::on($db_country)->orderBy('IDRol', 'ASC')->where('IDUsuarioAdicional', $user_id)->get()->groupBy('IDRol')->map(fn($IDRol) => $IDRol->pluck('IDFormulario'))->sortByDesc('IDFormulario');
                $permissions->permissions = PermisosUsuariosAdicionales::on($db_country)->select('IDPermiso')->where('IDUsuarioAdicional', $user_id)->pluck('IDPermiso');
                break;
            case "T":
                $permissions->roles = [];
                $permissions->permissions = [];
                break;
        }

        return $permissions;
    }

    public function getAdditionalUsers(Usuario $user, $isAdditional, $additionalId, $country, array $params)
    {
        try{
            $limit = isset($params['limit']) ? $params['limit']:null;
            $force = isset($params['force']) ? $params['force']:null;

            $columns = [
                'UsuariosAdicionales.IDUsuarioAdicional AS idUserAdditional',
                'UsuariosAdicionales.Email AS email',
                'UsuariosAdicionales.Tipo as type',
                'UsuariosAdicionales.Activo as active'
            ];

            // Determinar si es empresa padre (tiene hijos), empresa hija (tiene IDUsuarioPadre), o usuario admin
            $isParentCompany = Usuario::on($country)->where('IDUsuarioPadre', $user->IDUsuario)->exists();
            $isChildCompany = !empty($user->IDUsuarioPadre);
            $isAdmin = !$isAdditional; // Usuario principal (no adicional) es admin

            // Si es empresa padre, hija o admin: listar todos sin filtro de roles/permisos
            $skipRoleFilter = $isParentCompany || $isChildCompany || $isAdmin;

            // Condición para filtrar por tipo, rol y formulario (solo si no se omite el filtro)
            $typeCondition = function ($query) use ($skipRoleFilter) {
                if ($skipRoleFilter) {
                    // Sin filtro de roles/permisos - todos los usuarios activos
                    $query->whereIn('UsuariosAdicionales.Tipo', ['A', 'B', 'C', 'T']);
                } else {
                    $query->whereIn('UsuariosAdicionales.Tipo', ['A', 'T'])
                        ->orWhere(function ($q) {
                            $q->where('UsuariosAdicionales.Tipo', 'B')
                                ->where('r.Nombre', 'Clientes y ventas');
                        })
                        ->orWhere(function ($q) {
                            $q->where('UsuariosAdicionales.Tipo', 'C')
                                ->where('f.Nombre', 'presupuestose');
                        });
                }
            };

            // Solo usuarios adicionales propios de la empresa actual (hija o padre)
            $ownAdditionalUsers = UsuariosAdicionales::on($country)->select($columns)
                ->leftJoin('RolesUsuariosAdicionales as rua', 'rua.IDUsuarioAdicional', '=', 'UsuariosAdicionales.IDUsuarioAdicional')
                ->leftJoin('Roles as r', 'r.IDRol', '=', 'rua.IDRol')
                ->leftJoin('RolesPersonalizadosUsuariosAdicionales as rp', 'rp.IDUsuarioAdicional', '=', 'UsuariosAdicionales.IDUsuarioAdicional')
                ->leftJoin('Formularios as f', 'f.IDFormulario', '=', 'rp.IDFormulario')
                ->where('UsuariosAdicionales.IDUsuario', $user->IDUsuario)
                ->where('UsuariosAdicionales.Activo', true)
                ->where($typeCondition)
                ->distinct();

            // Si es empresa hija, agregar usuarios del padre con acceso explícito
            if ($isChildCompany) {
                $parentAdditionalUsers = UsuariosAdicionales::on($country)->select($columns)
                    ->join('UsuariosEmpresa', 'UsuariosAdicionales.IDUsuarioAdicional', '=', 'UsuariosEmpresa.IDUsuarioAdicional')
                    ->leftJoin('RolesUsuariosAdicionales as rua', 'rua.IDUsuarioAdicional', '=', 'UsuariosAdicionales.IDUsuarioAdicional')
                    ->leftJoin('Roles as r', 'r.IDRol', '=', 'rua.IDRol')
                    ->leftJoin('RolesPersonalizadosUsuariosAdicionales as rp', 'rp.IDUsuarioAdicional', '=', 'UsuariosAdicionales.IDUsuarioAdicional')
                    ->leftJoin('Formularios as f', 'f.IDFormulario', '=', 'rp.IDFormulario')
                    ->where('UsuariosAdicionales.IDUsuario', $user->IDUsuarioPadre)
                    ->where('UsuariosEmpresa.IDUsuario', $user->IDUsuario)
                    ->where('UsuariosAdicionales.Activo', true)
                    ->where($typeCondition)
                    ->distinct();

                $additionalUsers = $ownAdditionalUsers->union($parentAdditionalUsers)->orderBy('email');
            } else {
                $additionalUsers = $ownAdditionalUsers->orderBy('email');
            }

            if($isAdditional && !$force) {
                $additionalUser = UsuariosAdicionales::on($country)->select($columns)
                    ->where('IDUsuarioAdicional', $additionalId)
                    ->first();

                if($additionalUser && $additionalUser->type == 'A')
                    $result = $additionalUsers->get();
                else
                    $result = $additionalUser;
            } else {
                $result = $additionalUsers->get();
            }

            return !$limit ? $result : collect($result)->paginate($limit);
        } catch (Exception $ex) {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

    public function getObservations($country, $user){

        $columns = [
            'ObservacionesRemito AS dispatchNoteObservation',
            'ObservacionesFc AS fcObservation',
            'ObservacionesPresupuestos as budgetObservation',
            'ObservacionesOrdenesPago as paymentOrderObservation'
            ];

        return Usuario::on($country)->select($columns)
                ->where('IDUsuario', $user)
                ->first();
    }

    public function createChildUser(object $payload)
    {
        //Validaciones
        if($this->mailExists($payload->email, $payload->country))
                throw new ContabiliumException('USER_EMAIL_EXIST');

        if(Usuario::on($payload->country)->where('CUIT', $payload->cuit)->first())
                throw new ContabiliumException('USER_CUIT_EXIST');

        // if($this->exceedsCompanyLimit($payload->country, $payload->userId, $payload->parentId, $payload->planId))
        //         throw new ContabiliumException('LIMITATIONS_CUIT_MAX_USAGE');

        if(!City::on($payload->country)->where('IDCiudad', $payload->idCiudad)->first())
                throw new ContabiliumException('USER_CITY_NOT_EXIST');

        if(!Province::on($payload->country)->where('IDProvincia', $payload->idProvincia)->first())
                throw new ContabiliumException('USER_STATE_NOT_EXIST');

        if(City::on($payload->country)->where('IDCiudad', $payload->idCiudad)->first()->IDProvincia != $payload->idProvincia)
                throw new ContabiliumException('USER_CITYANDSTATE_NOT_MATCH');

        try {
            DB::beginTransaction();
            //Usuario
            $currentUser = Usuario::on($payload->country)->where('IDUsuario', $payload->userId)->first();
            $userRepository = new UserRepository();
            $user = $userRepository->createChildUser($payload, $currentUser);

            //Moneda
            $currencyRepository = new CurrencyRepository();
            $currencyBaseId = $currencyRepository->getCurrencies()->where('PorDefecto', true)->first()->IDMonedaBase;
            $currency = $currencyRepository->createCurrencyByUserId($user->IDUsuario, $currencyBaseId);

            //Punto de venta
            $salesPointRepository = new PuntosDeVentaRepository($user->IDUsuario, $payload->country);
            $salesPoint = $salesPointRepository->createFromRegister(1);

            //Rubros
            $headingRepository = new HeadingRepository();
            $headingRepository->createHeadingWithIdUser($user->IDUsuario, $payload->userId);

            //Inventarios
            $inventoriesRepository = new InventariosRepository($user->IDUsuario, null, $payload->country);
            $inventory = $inventoriesRepository->create($currentUser->IDProvincia, $currentUser->IDCiudad, $user->Telefono);

            //Cajas
            $checkoutRepository = new CajasRepository($user->IDUsuario, $payload->country);
            $checkouts = $checkoutRepository->create($currency->IDMoneda);

            //Bancos
            $banksRepository = new BancosRepository($user->IDUsuario, $payload->country);
            $banksRepository->createInitial($currency->IDMoneda);

            //Condiciones de venta
            $saleConditionsRepository = new CondicionesVentaRepository($user->IDUsuario, $payload->country);
            $saleConditionsRepository->createInitial($checkouts->IDCaja);

            //Usuarios Adicionales
            $additionalUsersRepository = new UsuariosAdicionalesRepository($user->IDUsuario, $payload->country);
            $additionalUser = $additionalUsersRepository->createAdditionalUser($payload->email, $payload->pwd);

            $userCompanyRepository = new UsuarioEmpresaRepository($user->IDUsuario, $payload->country);
            $userCompanyRepository->createUserCompany($additionalUser->IDUsuarioAdicional);

            $salePointsAdditionalUserRepository = new SalePointsAdditionalUsersRepository($payload->country);
            $salePointsAdditionalUserRepository->createSalePointAdditionalUser($salesPoint->IDPuntoVenta, $additionalUser->IDUsuarioAdicional);

            $savingAdditionalUserBankRepository = new CajasUsuariosAdicionalesRepository($user->IDUsuario, $payload->country);
            $savingAdditionalUserBankRepository->createSavingBanks($checkouts->IDCaja, $additionalUser->IDUsuarioAdicional);

            $inventoriesAdditionalUser = new InventoriesAdditionalUsersRepository($payload->country);
            $inventoriesAdditionalUser->createSalePointAdditionalUser($inventory->IDInventario, $additionalUser->IDUsuarioAdicional);

            $limitations = new LimitationsMongoRepository($currentUser->IDUsuario, $payload->country);
            $limitations->addLimitationUsage('cuits', $payload->planId, 1, false, true);
            $limitations->createUserLimitation($payload->planId, $user->IDUsuario);

            $categoriesRepository = new CategoriesRepository($user->IDUsuario, $payload->country);
            $categoriesRepository->createInitial();

            $usuarioConfirmacionRepository = new UsuariosConfirmacionRepository($user->IDUsuario, $payload->country);
            $usuarioConfirmacion = $usuarioConfirmacionRepository->createInitial();
            $usuarioConfirmacion->update([
                'Confirmacion' => 1,
                'FechaConfirmacion' => date('Y-m-d H:i:s'),
            ]);

            // Plan Corporativo - Configurar plan de cuentas si el usuario padre usa plan corporativo
            if($currentUser->UsaPlanCorporativo) {
                DB::connection($payload->country)->statement('exec ConfigurarPlanCorporativo ' . $user->IDUsuario);

                $bancos = $user->bancos;
                $banco_plan_cuenta_service = new BancoPlanDeCuentaService();
                foreach($bancos as $banco)
                {
                    $banco_plan_cuenta_service->createDefaultCorporativo($banco);
                }

                $caja_plan_cuenta_service = new CajaPlanDeCuentaService();
                $caja_plan_cuenta_service->createDefaultCorporativo($checkouts);
            }

            $userTokenV2 = TokenV2::on($payload->country)
                    ->where('IDUsuario', $currentUser->IDUsuario)
                    ->orderBy('IDToken', 'desc')
                    ->first();

            if ($userTokenV2 && $userTokenV2->FechaExpiracionTokenV2 >= date('Y-m-d H:i:s')) {
                $userTokenV2->FechaExpiracionTokenV2 = date('Y-m-d H:i:s');
                $userTokenV2->save();
            }

            DB::commit();

            return $user->IDUsuario;

        } catch (Exception $ex) {
            DB::rollBack();
            Log::info('storeChildUser_code_error', [$ex->getMessage()]);
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

    public function inactivateChildUser(object $payload)
    {
        $childUserDB = Usuario::on($payload->country)->where('IDUsuario', $payload->putUserId)->first();

        if(!$childUserDB)
            throw new ContabiliumException('USER_CHILDUSER_NOT_EXIST');

        if($childUserDB->Activo == false)
            throw new ContabiliumException('USER_CHILDUSER_INACTIVATE_EXIST');

        if($childUserDB->IDUsuarioPadre != $payload->userId)
            throw new ContabiliumException('USER_PARENT_DISTINCT');

        // Validate parent user password
        $parentUser = Usuario::on($payload->country)->where('IDUsuario', $payload->userId)->first();
        if(!$parentUser) {
            throw new ContabiliumException('USER_NOT_EXIST');
        }

        if($parentUser->Pwd !== $payload->password) {
            throw new ContabiliumException('INVALID_PASSWORD');
        }

        $limitationUser = (new LimitationsMongoRepository($payload->putUserId, $payload->country))
                           ->getLimitationWithUserId($payload->putUserId);

        if ($limitationUser) {
            if ($limitationUser->inactive)
                throw new ContabiliumException('USER_CHILDUSER_INACTIVATE_LIMITATION_EXIST');
        }

        try{

            DB::beginTransaction();

            //Usuario
            $userRepository = new UserRepository();
            $user = $userRepository->inactivateChildUser($childUserDB, $payload);

            //TareasAdmin
            $adminTasksRepository = new AdminTasksRepository;
            $adminTasks = $adminTasksRepository->create($payload->country, $payload->userName, $childUserDB);

            DB::commit();

            return true;

        } catch (Exception $ex) {
            DB::rollBack();
            Log::info('desactivateChildUser_code_error', [$ex->getMessage()]);
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

    public function exceedsCompanyLimit($country, $userId, $parentId, $planId)
    {
        if (!$parentId && $planId < 100) {
            $numCompanies = Usuario::on($country)->where('IDUsuarioPadre', $userId)->where('Activo', true)->get();
            $NumberAuthorizedCompanies = self::getMaxCompaniesByPlanAndCountry($planId, $country);

            if ($numCompanies->count() >= (int)$NumberAuthorizedCompanies)
                return true;
        }
        return false;
    }

    public static function getMaxCompaniesByPlanAndCountry(int $planId, string $country): int
    {
        return match([$planId, $country]) {
            [Plans::Full->value, 'ar'] => 2, // 2 hijas
            [Plans::Full->value, 'cl'], [Plans::Full->value, 'uy'], [Plans::Full->value, 'py'] => 1, // 1 hija
            [Plans::Pro->value, 'ar'] => 1, // 1 hija
            [Plans::Free->value, 'ar'] => 1, // 1 hija
            [Plans::Contable->value, 'ar'] => 19, // 19 hijas
            [Plans::Free->value, 'cl'], [Plans::Free->value, 'uy'], [Plans::Free->value, 'py'] => 1, // 1 hija
            [Plans::Contable->value, 'cl'], [Plans::Contable->value, 'uy'], [Plans::Contable->value, 'py'] => 19, // 19 hijas
            default => 0
        };
    }

    public function showAddin($user, $id)
    {
        $country = JWTAuth::country();
        $userId = is_object($user) ? $user->IDUsuario : $user;

        $showAddin = (new UsuarioAddinRepository($userId, $country))->showAddin($user, $id);

        if ($showAddin)
            return $showAddin;
        else
            throw new ContabiliumException('USER_ADDIN_NOT_EXIST');
    }

    private function isFromLandingTelecom(Request $request)
    {
        return isset($request->promotion_code) && $request->promotion_code == "standard|partners|Lead|abierta|Telecom-arg";
    }

    public function getAutomaticInvoiceConfig(string $country, int $userId) {
        $config = ConfiguracionUsuario::on($country)
            ->where('IDUsuario', $userId)
            ->whereIn('Nombre', [
                'FADiasHastaOV',
                'FAEstadoFacturacion',
                'FAFechaInicio',
                'FAFechaUltimaOV'
            ])
            ->get();

        $configArray = [
            "FADiasHastaOV" => null,
            "FAEstadoFacturacion" => "N",
            "FAFechaInicio" => null,
            "FAFechaUltimaOV" => null,
        ];

        if(!$config->isEmpty()) {
            foreach($config as $item) {
                $configArray[$item->Nombre] = $item->Valor;
            }
        }

        return $configArray;
    }

    public function getIntegrationInvoiceConfig(string $country, int $userId) {
        $config = \DB::connection($country)
            ->table('Integraciones as i')
            ->select([
                'i.IDIntegracion',
                'i.Tipo',
                'ci.Nombre as ConfiguracionIntegracionNombre',
                'ci.Valor as ConfiguracionIntegracionValor',
                'pii.Valor as NombreIntegracion',

            ])
            ->leftJoin('ConfiguracionIntegracion as ci', function($join) {
                $join->on('i.IDIntegracion', '=', 'ci.IDIntegracion')
                    ->where('ci.Nombre', '=', 'FAIntegracionActivo');
            })
            ->leftJoin('ParametrosIntegracion as pii', 'i.IDIntegracion', '=', 'pii.IDIntegracion')
            ->where('i.IDUsuario', $userId)
            ->where('pii.Clave', 'NickName')
            ->whereNull('i.FechaEliminacion')
            ->whereIn('i.Tipo', ['MercadoLibre', 'TiendaNube'])
            ->groupBy(
                'i.IDIntegracion',
                'i.Tipo',
                'ci.Nombre',
                'ci.Valor',
                'pii.Valor'
            )
            ->get();

        $configArray = [];

        if(!$config->isEmpty()) {
            $integrations = [];
            foreach($config as $item) {
                $integrationConfig['IDIntegracion'] = $item->IDIntegracion;
                $integrationConfig['Tipo'] = $item->Tipo;
                $integrationConfig['Nombre'] = $item->NombreIntegracion;
                $integrationConfig['FAIntegracionActivo'] = $item->ConfiguracionIntegracionValor ? 1 : 0;

                $configArray[] = $integrationConfig;
            }
        }
        return $configArray;
    }

    public function getCompany(string $country, int $userId) {
       return UsuarioView::on($country)->where('IDUsuario', $userId)->first();
    }
}
