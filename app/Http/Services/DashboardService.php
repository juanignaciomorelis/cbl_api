<?php

namespace App\Http\Services;

use App\Http\Requests\ChangeTypeRequest;
use App\Repositories\Mssql\ComprasRepository;
use App\Repositories\Mssql\CajasRepository;
use App\Models\CajasUsuariosAdicionales;
use App\Repositories\Mssql\ConfiguracionUsuarioRepository;
use App\Repositories\Mssql\PlanesPagosRepository;
use App\Repositories\Mssql\ComprobantesRepository as ComprobantesRepositorySql;
use App\Repositories\Mssql\LogMassiveProcessRepository;
use App\Models\CajaView;
use App\Repositories\Mssql\MonedaBaseRepository;
use App\Models\Monedas;
use App\Models\Usuario;
use App\Models\UsuariosAdicionales;
use App\Models\PlanesPagos;
use App\Models\RolesUsuariosAdicionales;
use App\Models\UsuarioView;
use App\Repositories\Mssql\AlertasGeneradasRepository;
use App\Repositories\Redis\expirationPlanPopUp;
use App\Repositories\Mssql\MonedasRepository;
use App\Http\Services\UserChangeTypeService;
use App\Repositories\Mssql\CajasUsuariosAdicionalesRepository;
use App\Domain\DTO\AccountSetupProgressDTO;
use App\Http\Services\ClickHouseService;
use DateInterval;
use DateTime;
use DateTimeImmutable;


class DashboardService {
    const ROL_PROVIDERS_SALES   = 1;
    const ROL_CUSTOMERS_SALES   = 2;
    const ROL_TREASURY          = 3;
    const ROL_REPORTS           = 4;
    const ROL_TOOLS             = 5;
    const ROL_RRHH              = 6;
    const ROL_ACCOUNTING        = 7;
    const ROL_INVENTORIES       = 8;

    public function getPendingBills(int $user_id, bool $is_additional, int $additional_id, string $user_type, string $db_country)
    {
        if ($is_additional && $user_type != "A") {
            $rol = $this->getRoles($additional_id, $db_country);
            if (
                !in_array(SELF::ROL_PROVIDERS_SALES, $rol) ||
                !in_array(SELF::ROL_CUSTOMERS_SALES, $rol) ||
                !in_array(SELF::ROL_REPORTS, $rol)
            ) {
                return ['Error' => 'No tiene permisos'];
            }
        }   

        $moneda = $this->getUserAndCurrency($is_additional, $additional_id, $user_id, $db_country);

        $compras_repository = new ComprasRepository($user_id, $db_country);
        $results = $compras_repository->getPendingBillsBuilder();

        $pendingBills = new \stdClass();
        $pendingBills->Items = array();
        $pendingBills->TotalItems = $results->count();

        $currencySymbol = MonedaBaseRepository::getSymbol($db_country, $moneda->IDMonedaBase);

        foreach ($results->orderBy('FechaPrimerVencimiento','ASC')->take(5)->get() as $factura) {

            $data = new \stdClass();
            $data->ID = $factura->IDCompra;
            $data->Fecha = date("Y-m-d", strtotime($factura->Fecha));
            $data->FechaPrimerVencimiento = date("Y-m-d", strtotime($factura->FechaPrimerVencimiento));
            $data->RazonSocial = strtoupper($factura->persona->NombreFantansia == "" ? $factura->persona->RazonSocial : $factura->persona->NombreFantansia);
            $data->Numero = "{$factura->Tipo} {$factura->NroFactura}";
            $data->Currency = $currencySymbol;

            $data->ImporteTotalNeto = $db_country == "cl" ? (float) round($factura->Saldo,0) : (float) round($factura->Saldo,2);
            array_push($pendingBills->Items, $data);
        }

        return $pendingBills;
    }


    public function getPendingPayment(int $user_id, bool $is_additional, int $additional_id, string $user_type, string $db_country)
    { 
        if ($is_additional && $user_type != "A") {
            $rol = $this->getRoles($additional_id, $db_country);
            if (!in_array(SELF::ROL_CUSTOMERS_SALES, $rol)){
                return ['Error'];
            }
        }

        $moneda = $this->getUserAndCurrency($is_additional, $additional_id, $user_id, $db_country);

        $currencySymbol = MonedaBaseRepository::getSymbol($db_country, $moneda->IDMonedaBase);

        $comprobantes_repository = new ComprobantesRepositorySql($user_id, $db_country);

        $results = $comprobantes_repository->getPendingPayment();

        $results = $db_country == "cl" ? (float)(round($results,0)) : (float)(round($results,2));

        return [
            'total' => $results
        ];

    }

    public function getSavingBanks(int $user_id, string $user_type, bool $is_additional, int $additional_id, string $plan_name, string $db_country)
    {
        
        if ($plan_name == "Lite") {
            return ['Error'];
        }
        
        if ($is_additional && $user_type === "B") {
            $rol = $this->getRoles($additional_id, $db_country);
        }

        if ($is_additional && $user_type != "A") 
        {
            if (empty($rol) || !in_array(SELF::ROL_TREASURY, $rol)) 
            {
                return ['Error'];
            }

        }

        $keyBank = [];
        
        if ($is_additional)
        {
            $bankAdditionalUser = new CajasUsuariosAdicionalesRepository($additional_id, $db_country);
            $banksList = $bankAdditionalUser->getSavingBanks();
            
            foreach ($banksList as $bank) {
                $keyBank[] = $bank->IDCaja;
            }
        }

        $cajas_repository = new CajasRepository($user_id, $db_country);
        $results = $cajas_repository->getActiveSavingBanks();
        $savingBanks = array();

        foreach ($results as $savingBank) {
            if ($is_additional && !in_array($savingBank->IDCaja, $keyBank)) {
                continue;
            }

            $data = new \stdClass();
            $data->ID = $savingBank->IDCaja;
            $data->Nombre = $savingBank->Nombre;
            $data->Currency = $savingBank->moneda->monedabase->CodigoMoneda;
            $data->Total = $this->getTotalFromSavingBank($user_id, $savingBank->IDCaja, $savingBank->moneda->IDMoneda, $db_country);
            array_push($savingBanks, $data);
        }

        return $savingBanks;
    }

    public function getChangeType(int $userId, string $db_country) {
        $configuracionusuario_repository = new ConfiguracionUsuarioRepository($userId, $db_country);
        $changeType = $configuracionusuario_repository->getChangeType();
        
        $logMassiveProcess = new LogMassiveProcessRepository($userId, $db_country);
        $lastProcessDate = $logMassiveProcess->getLastUpdateChageType();

        return [
            "change_type" => isset($changeType) ? $changeType->Valor : "1",
            "last_process_date" => isset($lastProcessDate) ? $lastProcessDate->Inicio : $lastProcessDate
        ];
    }

    public function updateChangeType(int $userId, ChangeTypeRequest $request, string $dbCountry) {
        $changeTypeValue = $request->changeType;

        try {
            $confUserRepository = new ConfiguracionUsuarioRepository($userId, $dbCountry);
            $currentChangeType = $confUserRepository->getChangeType();

            //La unica tabla que acepta un string, es ConfiguracionUsuario
            $changeTypeString = number_format($changeTypeValue, $confUserRepository->getImportDecimals(), ',', '');
            if(is_null($currentChangeType)) {
                //si no existe lo creo
                $confUserRepository->createChangeType($changeTypeString);
            } else {
                //si existe lo actualizo
                $confUserRepository->updateChangeType($currentChangeType, $changeTypeString);
            }
            unset($changeTypeString);

            $userGlobalChangeTypeService = new UserGlobalChangeTypeService($userId, $dbCountry);
            $userGlobalChangeTypeService->createChangeType($changeTypeValue);

            $userChangeTypeService = new UserChangeTypeService($userId, $dbCountry);

            $currencyRepository = new MonedasRepository($userId, $dbCountry);
            $defaultCurrency = $currencyRepository->getDefaultCurrency();
            $userChangeTypeService->saveUserChangeType($defaultCurrency->IDMoneda, $changeTypeValue);

            $secondaryCurrency = $currencyRepository->getSecondaryCurrency();

            if(!is_null($secondaryCurrency)) {
                $userChangeTypeService->saveUserChangeType($secondaryCurrency->IDMoneda, $changeTypeValue);
                
                /*  INTEGRACIONES A REVISAR
                // Se paso la logica de ProductService a ConceptService
                if($updateIntegrations) {
                    $logMassiveProcess = new LogMassiveProcessService($userId, $dbCountry);
                    $startProcessLog = $logMassiveProcess->startProcess(0, 'ActualizarTipoDeCambioGlobal', '');
                    $processLogId = $startProcessLog->IDProceso;

                    //NotificarProductosEnMonedaSecundaria (ACHE.Negocio/Integraciones/IntegracionCommon.cs) encola notificaciones en opn
                    //hay que revisar bien.

                    //ProductService se migro a concepts
                    $productService = new ConceptService($userId, $dbCountry);
                    $products = $productService->getProductsIdsByCurrency($secondaryCurrency->IDMoneda);

                    $integrationService = new IntegrationService($userId, $dbCountry);
                    $integrationService->queueNotificationToOPN($products, 'ActualizacionMasiva', '', 0, '', true);

                        #Finalizar log proceso
                }
                */
            }

        } catch (\Exception $e) {
            return $e->getMessage();
        }

        return true;
    }

    public function getNotifications(int $user_id, bool $is_additional, int $additional_id, string $db_country) {

        $pagosplanes_repository = new PlanesPagosRepository($user_id, $db_country);

        if($is_additional) {
            $user_id = (int)UsuarioView::on($db_country)->where('IDUsuarioAdicional', $additional_id)->first()->IDUsuario;
        }

        $alertasgeneradas_repository = new AlertasGeneradasRepository($user_id, $db_country);

        $results = $alertasgeneradas_repository->getGeneratedAlerts($user_id, $db_country);
        $response = new \stdClass();
        $response->generatedAlerts = array();
        $response->planAlert = new \stdClass();

        foreach ($results as $alert) {
            $data = new \stdClass();
            $data->id  = $alert->IDAlertasGeneradas;
            $data->type = $alert->alerta->AvisoAlerta == "El pago a un proveedor es" ? "1" : "0";
            $data->idGeneratedAlert = ($data->type == "1") ? $alert->IDPagos : $alert->IDCobranzas;

            $data->message = $alert->NroComprobante . (($data->type == "1") ? " Al Proveedor: " : " Al Cliente: ") . $alert->persona->RazonSocial;
            array_push($response->generatedAlerts, $data);
        }
        
        if (!$this->getUsesAutomaticDebit($user_id, $db_country)) {
            $plan = $pagosplanes_repository->getActivePlan();
            
            if ($plan != null) {
                
                $planes = PlanesPagos::on($db_country)->where([
                    ['IDUsuario', '=', $plan->IDUsuario],
                    ['FechaInicioPlan', '<=', $plan->FechaFinPlan]
                ])->count();

                if ($planes > 0) {
                    $diferencia = (int)((strtotime($plan->FechaFinPlan) - time()) / (60 * 60 * 24));

                    if ($diferencia <= 5) {
                        $response->planAlert->plan = $plan->plan->Nombre;
                        $response->planAlert->message = $diferencia == 1 ? "Su plan vence en " . $diferencia . " día." : "Su plan vence en " . $diferencia . " días.";
                    }
                }
            }                
        }

        return $response;
    }


    public function readNotifications(int $user_id, string $db_country, int $idAlert) {
        $notificationRepository = new AlertasGeneradasRepository($user_id, $db_country);
        $alert = $notificationRepository->getGenerateAlert($idAlert);

        return $alert ? $notificationRepository->setAsRead($idAlert) : false;
    }


    public function ComparativeSales(int $user_id, string $user_type, bool $is_additional, int $additional_id, string $db_country)
    {
        if ($is_additional && $user_type == "B") {
            $rol = $this->getRoles($additional_id, $db_country);
        }

        if ($is_additional && $user_type != "A") 
        {
            if (empty($rol) || !in_array(SELF::ROL_CUSTOMERS_SALES, $rol) || !in_array(SELF::ROL_REPORTS, $rol)) 
            {
                return ["Error"];
            }
        }

        $moneda = $this->getUserAndCurrency($is_additional, $additional_id, $user_id, $db_country);

        $currencySymbol = MonedaBaseRepository::getSymbol($db_country, $moneda->IDMonedaBase);

        $IDMoneda = $moneda->IDMoneda;

        $comprobantes_repository = new ComprobantesRepositorySql($user_id, $db_country);

        $current_month  = $comprobantes_repository->getCurrentMonth($IDMoneda);
        $previous_month = $comprobantes_repository->getPreviousMonth($IDMoneda);

        $currentTotal   = $comprobantes_repository->getTotalCurrentMonth($IDMoneda);
        $previousTotal  = $comprobantes_repository->getTotalPreviousMonth($IDMoneda);
        $currentTotal   = (float) round($currentTotal[0]->Total,2);
        $previousTotal  = (float) round($previousTotal[0]->Total,2);

        $dateCurrentMonth   = new DateTimeImmutable('first day of this month');
        $datePreviousMonth  = $dateCurrentMonth->sub(new DateInterval('P1M'));

        $response = [
            'CurrentMonthName'      => substr(config("month.".$dateCurrentMonth->format('F')),0,3),
            'PreviousMonthName'     => substr(config("month.".$datePreviousMonth->format('F')),0,3),
            'CurrentMonth'          => $comprobantes_repository->dayToDay($current_month, $dateCurrentMonth),
            'PreviousMonth'         => $comprobantes_repository->dayToDay($previous_month, $datePreviousMonth),
            'TotalCurrentMonth'     => $currentTotal,
            'TotalpreviousMonth'    => $previousTotal,
            'Currency'              => $currencySymbol
        ];

        return $response;
    }

    public function salesVsBuys(int $user_id, string $user_type, bool $is_additional, int $additional_id, string $db_country)
    {
        if ($is_additional && $user_type === "B") {
            $rol = $this->getRoles($additional_id, $db_country);
        }

        if ($is_additional && $user_type != "A") 
        {
            if (empty($rol) || !in_array(SELF::ROL_CUSTOMERS_SALES, $rol) || !in_array(SELF::ROL_PROVIDERS_SALES, $rol) || !in_array(SELF::ROL_REPORTS, $rol)) 
            {
                return ["Error"];
            }
        }

        $moneda = $this->getUserAndCurrency($is_additional, $additional_id, $user_id, $db_country);

        $currencySymbol = MonedaBaseRepository::getSymbol($db_country, $moneda->IDMonedaBase);

        $comprobantesRepository = new ComprobantesRepositorySql($user_id, $db_country);
        $comprasRepository      = new ComprasRepository($user_id,$db_country);

        $salesIncome = $comprobantesRepository->salesVsBuys($moneda->IDMoneda);
        $buysExpense = $comprasRepository->salesVsBuys($moneda->IDMoneda);

        return [
            [
                'name' => "Ventas",
                'data' => $comprobantesRepository->sixPreviusMonth($salesIncome)
            ],
            [
                'name' => "Compras",
                'data' => $comprobantesRepository->sixPreviusMonth($buysExpense)
            ],
            [
                'lastUpdate' => null,
                'Currency' => $currencySymbol
            ]
        ];

    }

    public function AnnualSales(int $user_id, string $user_type, bool $is_additional, int $additional_id, string $db_country)
    {
        if ($is_additional && $user_type === "B") {
            $rol = $this->getRoles($additional_id, $db_country);
        }

        if ($is_additional && $user_type != "A") 
        {
            if (empty($rol) || !in_array(SELF::ROL_CUSTOMERS_SALES, $rol)) 
            {
                return ["Error"];
            }
        }

        $moneda = $this->getUserAndCurrency($is_additional, $additional_id, $user_id, $db_country);

        $IDMoneda = $moneda->IDMoneda;

        $comprobantes_repository = new ComprobantesRepositorySql($user_id, $db_country);

        $currentYear = $comprobantes_repository->getCurrentYear($IDMoneda);
        
        $currencySymbol = MonedaBaseRepository::getSymbol($db_country, $moneda->IDMonedaBase);

        return [
            'Total' => $db_country == "cl" ? (float) round($currentYear[0]->Total,0) : (float) round($currentYear[0]->Total,2),
            'Currency' => $currencySymbol
        ];
    }

    public function getTotalFromSavingBank(int $user_id, int $id_saving_bank, int $id_coin, string $db_country) {
        $idMonedaCaja = $id_coin;
        $idMonedaDef = Monedas::on($db_country)->where('IDUsuario', $user_id)->where('PorDefecto', 1)->first()->IDMoneda;
        $savingBankView = $this->getSavingBankView($user_id, $id_saving_bank, $db_country);
        
        foreach ($savingBankView as $sbv) {
            if ($sbv->TipoDeCambio == 0) $sbv->TipoDeCambio = 1;
            if ($sbv->TipoMovimiento == 'Egreso')
                $sbv->Importe = $idMonedaCaja != $idMonedaDef ? ($sbv->Importe * (-1)) / $sbv->TipoDeCambio : $sbv->Importe * (-1);
            if ($sbv->TipoMovimiento == 'Ingreso' && $sbv->IDMonedaMovimiento != $idMonedaCaja)
                $sbv->Importe = $this->getTotalChange($sbv->Importe, $sbv->TipoDeCambio, $idMonedaCaja, $sbv->IDMonedaMovimiento, $idMonedaDef);
        }

        $balance = $db_country == "cl"  ?   (float)(round($savingBankView->sum('Importe'),0)) 
                                        :   (float)(round($savingBankView->sum('Importe'),2))
        ;
        
        return $balance;
    }
    

    public function getTotalChange($mount, $change_type, $id_saving_bank_coin, $id_movement_coin, $id_default_coin) {
        if ($id_saving_bank_coin == $id_movement_coin){
            return $mount;
        }
        else {
            if ($id_movement_coin == $id_default_coin) return $mount / $change_type;
            else return $mount * $change_type;
        }
    }

    public function closedPopUp(int $userID, string $userType, mixed $parentID, bool $automaticDebit, mixed $daysExpired, string $dbCountry)
    {
        $showNotifications  = $this->ShowNotifications($userID, $userType, $parentID, $automaticDebit, $daysExpired, $dbCountry);
        $statusCode         = $showNotifications->getStatusCode();

        $shownPopUp   = $statusCode == 200 ? $showNotifications->original["show_popup"] : false;

        $response    = response(null, 403);

        if ($shownPopUp) {
            $expirationPlanPopUp    = new expirationPlanPopUp($dbCountry, $userID);
            $expirationPlanPopUp->createTtlExpire();

            $response = response(null,200);
        }

        return $response;
    }

    public function ShowNotifications( int $userID, string $userType, mixed $parentID, bool $automaticDebit, mixed $daysExpired, string $dbCountry)
    {
        $response       = response(null,403);
        $visibleAlert   = false;
        $visiblePopUp   = false;
        
        if ($userType == "A" && is_null($parentID) && !is_null($daysExpired)) {
            
            $showPopUp          = false;
            $daysExpired        = (int)$daysExpired;
            $daysAlertDebit     = (int)env('DAYS_MSG_EXP_DEBIT');
            $daysPopUpDebit     = (int)env('AUTOMATIC_DEBIT_POPUP_DAYS');
            $daysAlertNoDebit   = (int)env('DAYS_MSG_EXP_NO_DEBIT');
            $daysPopUpNoDebit   = (int)env('NO_DEBIT_POPUP_DAYS');

            $paidPlansRepository = new PlanesPagosRepository($userID, $dbCountry);
            $plan = $paidPlansRepository->getActivePlan();
            if ($plan && new DateTime('now') >= $plan->FechaFinPlan ){
                $plan = null;
            }
           
            if ($automaticDebit && is_null($plan)) {
                $visibleAlert = $daysExpired >= $daysAlertDebit ? true : false;
                $visiblePopUp = $daysExpired >= $daysPopUpDebit ? true : false;
            }
            if (!$automaticDebit && is_null($plan)){
                $visibleAlert = $daysExpired >= $daysAlertNoDebit ? true : false;
                $visiblePopUp = $daysExpired >= $daysPopUpNoDebit ? true : false;
            }


            if ($visiblePopUp) 
            {
                $expirationPlanPopUp    = new expirationPlanPopUp($dbCountry, $userID);
                $popUpKey               = $expirationPlanPopUp->getTtlByUserId();
        
                if (!$popUpKey) 
                {
                    $showPopUp   = true;
                }                   
            }

            $response = response()->json(["show_alert" => $visibleAlert,"show_popup" => $showPopUp], 200);            
        }

                
        return $response;
    }

    public function getUsesAutomaticDebit(int $user_id, string $db_country)
    {        
        return Usuario::on($db_country)->where('IDUsuario', $user_id)->first()->TieneDebitoAutomatico;
    }

    public function getSavingBankView(int $user_id, int $id_saving_bank, string $db_country)
    {
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        
        return CajaView::on($db_country)
            ->where('IDUsuario', $user_id)
            ->where('IDCajas', $id_saving_bank)
            ->whereDate('Fecha', '<=', $yesterday)
            ->get();
    }

    private function getRoles($additional_id, $db_country)
    {
        $rol = RolesUsuariosAdicionales::on($db_country)->select('IDRol')->where('IDUsuarioAdicional', $additional_id)->pluck('IDRol');
        return json_decode($rol, true);
    }

    private function getUserAndCurrency($is_additional, $additional_id, $user_id, $db_country) 
    {
        if($is_additional) {
            $user_id  = UsuariosAdicionales::on($db_country)
                            ->select('IDUsuario')
                            ->where('IDUsuarioAdicional', $additional_id)
                            ->first()->IDUsuario;

            $moneda = Monedas::on($db_country)->where('IDUsuario', $user_id)->where('PorDefecto', 1)->first();

        } else {
            $moneda = Monedas::on($db_country)->where('IDUsuario', $user_id)->where('PorDefecto', 1)->first();
        }
        
        return  $moneda;
    }

    public function getAccountSetupProgress(int $user_id, string $user_type, string $db_country): AccountSetupProgressDTO
    {
        // Verificar si el usuario está en período de prueba
        if (!$this->isUserInTrialPeriod($user_id, $db_country)) {
            return new AccountSetupProgressDTO(
                showWidget: false,
                progress: 0,
                steps: []
            );
        }

        $progress = 0;

        // Paso 1: Configurar cuenta (25%)
        $accountConfigured = $this->isAccountConfigured($user_id, $db_country);
        if ($accountConfigured) {
            $progress += 25;
        }

        // Paso 2: Crear producto/servicio (25%)
        $productCreated = $this->hasProductsOrServices($user_id, $db_country);
        if ($productCreated) {
            $progress += 25;
        }

        // Paso 3: Crear cliente (25%)
        $clientCreated = $this->hasCustomers($user_id, $db_country);
        if ($clientCreated) {
            $progress += 25;
        }

        // Paso 4: Emitir primera factura (25%)
        $firstInvoiceEmitted = $this->hasEmittedInvoice($user_id, $db_country);
        if ($firstInvoiceEmitted) {
            $progress += 25;
        }

        return new AccountSetupProgressDTO(
            showWidget: true,
            progress: $progress,
            steps: [
                'accountConfigured' => $accountConfigured,
                'productCreated' => $productCreated,
                'clientCreated' => $clientCreated,
                'firstInvoiceEmitted' => $firstInvoiceEmitted
            ]
        );
    }

    private function isUserInTrialPeriod(int $user_id, string $db_country): bool
    {
        // Obtener el plan del usuario
        $user = Usuario::on($db_country)->find($user_id);

        if (!$user) {
            return false;
        }

        $planRepository = new PlanesPagosRepository($user_id, $db_country);
        $currentPlan = $planRepository->getCurrentPlan($user_id);

        if (!$currentPlan) {
            return false;
        }

        return $currentPlan->plan->Nombre === 'Prueba' || 
               $currentPlan->plan->IDPlan === 6; // PLAN_PRUEBA = 6
    }

    private function isAccountConfigured(int $user_id, string $db_country): bool
    {
        $user = Usuario::on($db_country)->find($user_id);

        if (!$user) {
            return false;
        }

        $requiredFields = [
            'RazonSocial' => $user->RazonSocial,
            'CUIT' => $user->CUIT,
            'Email' => $user->Email,
            'CondicionIva' => $user->CondicionIva,
            'Personeria' => $user->Personeria,
            'FechaInicioActividades' => $user->FechaInicioActividades,
            'IDProvincia' => $user->IDProvincia,
            'IDCiudad' => $user->IDCiudad,
            'Domicilio' => $user->Domicilio
        ];

        foreach ($requiredFields as $field => $value) {
            if (empty($value)) {
                return false;
            }
        }

        return true;
    }

    private function hasProductsOrServices(int $user_id, string $db_country): bool
    {
        $conceptsCount = \App\Models\Concept::on($db_country)
            ->where('IDUsuario', $user_id)
            ->count();

        return $conceptsCount > 0;
    }

    private function hasCustomers(int $user_id, string $db_country): bool
    {

        $customersCount = \App\Models\Persona::on($db_country)
            ->where('IDUsuario', $user_id)
            ->count();

        return $customersCount > 0;
    }

    private function hasEmittedInvoice(int $user_id, string $db_country): bool
    {

        $receiptsCount = \App\Models\Receipt::on($db_country)
            ->where('IDUsuario', $user_id)
            ->count();

        return $receiptsCount > 0;
    }

    public function getPendingPaymentModal(int $user_id, string $db_country): array
    {
        $result = [
            'show' => false,
            'plan' => ''
        ];

        try {
            // Obtener el usuario para verificar si tiene débito automático
            $user = Usuario::on($db_country)->find($user_id);
            
            if (!$user || !$user->TieneDebitoAutomatico) {
                return $result;
            }

            // Obtener fecha actual
            $hoy = new DateTime();
            $hasta = env('DAYS_GRACE_DEBIT', 14);

            // Verificar si la fecha actual está entre el día 2 y el día configurado
            if ($hoy->format('j') < 2 || $hoy->format('j') > $hasta) {
                return $result;
            }

            $planActual = $this->getUltimoPlanAceptado($user_id, $db_country);

            if (!$planActual || $planActual->FechaFinPlan >= $hoy->format('Y-m-d H:i:s')) {
                return $result;
            }

            $primerDiaMesActual = new DateTime($hoy->format('Y-m-01 00:00:00'));

            $existeContrato = \App\Models\Contrato::on($db_country)
                ->where('IDUsuario', $user_id)
                ->where('EstadoContrato', 'P')
                ->where('FechaAlta', $primerDiaMesActual->format('Y-m-d H:i:s'))
                ->orderBy('FechaAlta', 'desc')
                ->first();

            if ($existeContrato) {
                $planName = $this->getPlanName($existeContrato->IDPlan);
                
                $result = [
                    'show' => true,
                    'plan' => $planName
                ];
            }

            return $result;

        } catch (\Exception $e) {
            throw new \Exception($e->getMessage(), 400);
        }
    }

    private function getUltimoPlanAceptado(int $user_id, string $db_country)
    {
        // Obtener el último plan con estado "Aceptado" (equivalente a CheckoutCommon.ObtenerUltimoPlanAceptado())
        return PlanesPagos::on($db_country)
            ->where('IDUsuario', $user_id)
            ->where('Estado', 'Aceptado')
            ->orderBy('IDPlanesPagos', 'desc')
            ->first();
    }

    private function getPlanName(int $planId): string
    {
        // Mapeo de IDs de plan a nombres (ajustar según los planes disponibles)
        $planNames = [
            1 => 'Basic',
            2 => 'Standard', 
            3 => 'Premium',
            4 => 'Enterprise',
            5 => 'Trial',
            6 => 'Prueba'
        ];

        $planName = $planNames[$planId] ?? 'Plan' . $planId;
        
        // Remover "New" del nombre si existe (como en el código C#)
        return str_replace('New', '', $planName);
    }

    /**
     * Obtener unidades vendidas del mes actual, mes anterior y mismo mes año pasado (SQL Server)
     *
     * @param int $user_id
     * @param string $db_country
     * @return array
     */
    public function getUnitsSoldSql(int $user_id, string $db_country): array
    {
        $moneda = $this->getUserAndCurrency(false, null, $user_id, $db_country);
        $IDMoneda = $moneda->IDMoneda;

        $comprobantes_repository = new ComprobantesRepositorySql($user_id, $db_country);

        // Obtener datos del mes actual
        $currentMonth = $comprobantes_repository->getCurrentMonthUnits($IDMoneda);
        $currentMonthTotal = $comprobantes_repository->getTotalCurrentMonthUnits($IDMoneda);

        // Obtener datos del mes anterior
        $previousMonth = $comprobantes_repository->getPreviousMonthUnits($IDMoneda);
        $previousMonthTotal = $comprobantes_repository->getTotalPreviousMonthUnits($IDMoneda);

        // Obtener datos del mismo mes año pasado
        $lastYearSameMonth = $comprobantes_repository->getLastYearSameMonthUnits($IDMoneda);
        $lastYearSameMonthTotal = $comprobantes_repository->getTotalLastYearSameMonthUnits($IDMoneda);

        $currentMonthTotal = (float) round($currentMonthTotal, 2);
        $previousMonthTotal = (float) round($previousMonthTotal, 2);
        $lastYearSameMonthTotal = (float) round($lastYearSameMonthTotal, 2);

        $variation = 0;
        if ($lastYearSameMonthTotal > 0) {
            $variation = (($currentMonthTotal - $lastYearSameMonthTotal) / $lastYearSameMonthTotal) * 100;
        } elseif ($currentMonthTotal > 0) {
            $variation = 100;
        }

        return [
            "total" => $currentMonthTotal,
            "lastMonth" => $previousMonthTotal,
            "lastYearSameMonth" => $lastYearSameMonthTotal,
            "variation" => round($variation, 2)
        ];
    }

    /**
     * Obtener ranking de clientes (SQL Server)
     *
     * @param int $user_id
     * @param string $db_country
     * @param int $limit
     * @return array
     */
    public function getCustomersRankingSql(int $user_id, string $db_country, int $limit = 5): array
    {
        $moneda = $this->getUserAndCurrency(false, null, $user_id, $db_country);
        $IDMoneda = $moneda->IDMoneda;

        $comprobantes_repository = new ComprobantesRepositorySql($user_id, $db_country);

        // Obtener ranking de clientes de la semana anterior (lunes a domingo)
        $lastWeekStart = $this->getLastWeekStart();
        $lastWeekEnd = $this->getLastWeekEnd();
        
        // Logging detallado para debugging
        \Log::info('Using date range for ranking (SQL Server)', [
            'start_date' => $lastWeekStart,
            'end_date' => $lastWeekEnd,
            'user_id' => $user_id,
            'db_country' => $db_country,
            'current_date' => date('Y-m-d'),
            'current_day_of_week' => date('l'),
            'date_range_days' => (strtotime($lastWeekEnd) - strtotime($lastWeekStart)) / (60 * 60 * 24) + 1
        ]);

        $rankingData = $comprobantes_repository->getCustomersRanking($IDMoneda, $lastWeekStart, $lastWeekEnd, $limit);

        // Log para debugging
        \Log::info('Ranking data from SQL', [
            'user_id' => $user_id,
            'db_country' => $db_country,
            'data_count' => count($rankingData),
            'raw_data' => $rankingData
        ]);

        $formattedResult = [];
        foreach ($rankingData as $row) {
            $formattedResult[] = [
                'customer' => (string) $row->RazonSocial,
                'total' => (float) round($row->ImporteTotal, 6),
                'totalProduct' => (int) $row->Cantidad
            ];
        }

        \Log::info('Formatted ranking result', [
            'formatted_count' => count($formattedResult),
            'formatted_data' => $formattedResult
        ]);

        return $formattedResult;
    }

    /**
     * Obtener ventas del mes, mes anterior y año actual (SQL Server) - adaptado para ClickHouse
     *
     * @param int $user_id
     * @param string $db_country
     * @return array
     */
    public function getSalesSql(int $user_id, string $db_country): array
    {
        $moneda = $this->getUserAndCurrency(false, null, $user_id, $db_country);
        $IDMoneda = $moneda->IDMoneda;

        $comprobantes_repository = new ComprobantesRepositorySql($user_id, $db_country);

        $currentMonthTotal = $comprobantes_repository->getTotalCurrentMonth($IDMoneda);
        $previousMonthTotal = $comprobantes_repository->getTotalPreviousMonth($IDMoneda);
        $currentYearTotal = $comprobantes_repository->getTotalCurrentYear($IDMoneda);

        $currentMonthTotal = (float) round($currentMonthTotal[0]->Total, 2);
        $previousMonthTotal = (float) round($previousMonthTotal[0]->Total, 2);
        $currentYearTotal = (float) round($currentYearTotal[0]->Total, 2);

        $variation = 0;
        if ($previousMonthTotal > 0) {
            $variation = (($currentMonthTotal - $previousMonthTotal) / $previousMonthTotal) * 100;
        } elseif ($currentMonthTotal > 0) {
            $variation = 100;
        }

        return [
            "total" => $currentMonthTotal,
            "lastMonth" => $previousMonthTotal,
            "actualYear" => $currentYearTotal,
            "variation" => round($variation, 2)
        ];
    }

    /**
     * Obtener la fecha de ayer para filtros SQL Server
     *
     * @return string
     */
    private function getYesterdayDate(): string
    {
        $yesterday = new \DateTime('yesterday');
        return $yesterday->format('Y-m-d');
    }

    /**
     * Obtener el inicio de la semana anterior (lunes)
     *
     * @return string
     */
    private function getLastWeekStart(): string
    {
        // Obtener el lunes de esta semana
        $thisWeekMonday = new \DateTime('monday this week');
        // Restar 7 días para obtener el lunes de la semana anterior
        $lastWeekMonday = $thisWeekMonday->modify('-7 days');
        return $lastWeekMonday->format('Y-m-d');
    }

    /**
     * Obtener el final de la semana anterior (domingo)
     *
     * @return string
     */
    private function getLastWeekEnd(): string
    {
        // Obtener el domingo de esta semana
        $thisWeekSunday = new \DateTime('sunday this week');
        // Restar 7 días para obtener el domingo de la semana anterior
        $lastWeekSunday = $thisWeekSunday->modify('-7 days');
        return $lastWeekSunday->format('Y-m-d');
    }

    /**
     * Obtener posición de IVA (SQL Server) - para países distintos de Argentina
     *
     * @param int $user_id
     * @param bool $currentMonth
     * @param string $db_country
     * @return array
     */
    public function getVatPositionSql(int $user_id, bool $currentMonth, string $db_country): array
    {
        // Verificar si el stored procedure existe
        if (!$this->storedProcedureExists('RptIvaPosicion', $db_country)) {
            throw new \App\Exceptions\ContabiliumException('STORED_PROCEDURE_NOT_FOUND');
        }

            // Lógica dinámica de fechas basada en el parámetro currentMonth
            if ($currentMonth) {
                // Mes actual hasta ayer
                $fechaDesde = new \DateTime('first day of this month');
                $fechaHasta = new \DateTime('yesterday');
            } else {
                // Mes anterior completo
                $fechaDesde = new \DateTime('first day of last month');
                $fechaHasta = new \DateTime('last day of last month');
            }

            // Formatear fechas para SQL Server
            $fechaDesdeStr = $fechaDesde->format('Y-m-d 00:00:00');
            $fechaHastaStr = $fechaHasta->format('Y-m-d 23:59:59');

            
            // Ejecutar el stored procedure usando SET NOCOUNT ON (único enfoque que funciona)
            $results = \DB::connection($db_country)->select(
                "SET NOCOUNT ON; EXEC [dbo].[RptIvaPosicion] ?, ?, ?",
                [$fechaDesdeStr, $fechaHastaStr, $user_id]
            );

            $debitoFiscal = 0;
            $creditoFiscal = 0;
            $percepcionesIva = 0;
            $retencionesIva = 0;

            foreach ($results as $row) {
                $label = $row->Label ?? '';
                $sumatoria = (float) ($row->Sumatoria ?? 0);

                switch ($label) {
                    case 'Débito fiscal':
                        $debitoFiscal = $sumatoria;
                        break;
                    case 'Crédito fiscal':
                        // Los créditos fiscales pueden ser negativos, los convertimos a positivo para el cálculo
                        $creditoFiscal = abs($sumatoria);
                        break;
                    case 'Percepciones de IVA':
                        // Las percepciones pueden ser negativas, las convertimos a positivo para el cálculo
                        $percepcionesIva = abs($sumatoria);
                        break;
                    case 'Retenciones de IVA':
                        // Las retenciones pueden ser negativas, las convertimos a positivo para el cálculo
                        $retencionesIva = abs($sumatoria);
                        break;
                }
            }

            // Calcular valores según las fórmulas especificadas
            $salesVat = $debitoFiscal;
            $buysVat = $creditoFiscal + $percepcionesIva + $retencionesIva;
            $totalVat = $debitoFiscal - $buysVat;


        return [
            'salesVat' => round($salesVat, 2),
            'buysVat' => round($buysVat, 2),
            'totalVat' => round($totalVat, 2),
        ];
    }

    /**
     * Verificar si un stored procedure existe en la base de datos
     *
     * @param string $procedureName
     * @param string $db_country
     * @return bool
     */
    private function storedProcedureExists(string $procedureName, string $db_country): bool
    {
        try {
            $result = \DB::connection($db_country)->select(
                "SELECT COUNT(*) as count FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[{$procedureName}]') AND type in (N'P', N'PC')"
            );
            
            return isset($result[0]) && $result[0]->count > 0;
        } catch (\Exception $e) {
            \Log::error('Error verificando existencia del stored procedure: ' . $e->getMessage(), [
                'procedure_name' => $procedureName,
                'db_country' => $db_country
            ]);
            return false;
        }
    }

    /**
     * Obtener posición de IVA usando consulta SQL directa (fallback)
     *
     * @param string $fechaDesde
     * @param string $fechaHasta
     * @param int $user_id
     * @param string $db_country
     * @return array
     */
    private function getVatPositionDirectQuery_DISABLED(string $fechaDesde, string $fechaHasta, int $user_id, string $db_country): array
    {
        try {
            \Log::info("VAT Position - Ejecutando consulta SQL directa", [
                'user_id' => $user_id,
                'db_country' => $db_country,
                'fecha_desde' => $fechaDesde,
                'fecha_hasta' => $fechaHasta
            ]);

            // Obtener moneda por defecto del usuario
            $monedaResult = \DB::connection($db_country)->select(
                'SELECT dbo.ObtenerMonedaPorDefecto(?) as IDMonedaDefecto',
                [$user_id]
            );
            $IDMonedaDefecto = $monedaResult[0]->IDMonedaDefecto ?? 1;

            // Débito fiscal - replicando exactamente la lógica del stored procedure
            $debitoFiscalResult = \DB::connection($db_country)->select(
                "SELECT ISNULL(SUM(
                    CASE WHEN Tipo IN ('NCA','NCB','NCC','NCE','NCM')
                        THEN (CASE WHEN IDMoneda = ? 
                            THEN (dbo.ObtenerTotalIVA(idcomprobante)) * -1 
                            ELSE (dbo.ObtenerTotalIVA(idcomprobante)) * TipoDeCambio * -1 
                            END)
                        ELSE (CASE WHEN IDMoneda = ? 
                            THEN (dbo.ObtenerTotalIVA(idcomprobante))  
                            ELSE (dbo.ObtenerTotalIVA(idcomprobante)) * TipoDeCambio 
                            END)
                        END), 0) as Total
                 FROM comprobantes (nolock)
                 WHERE IDUsuario = ? 
                 AND ((UPPER(Modo)='E' AND FechaCAE IS NOT NULL AND FechaCAE <> '') OR (UPPER(Modo)='T'))
                 AND FechaComprobante >= ? AND FechaComprobante <= ?
                 AND tipo NOT IN ('COT', 'NCT')",
                [$IDMonedaDefecto, $IDMonedaDefecto, $user_id, $fechaDesde, $fechaHasta]
            );
            $debitoFiscal = (float) ($debitoFiscalResult[0]->Total ?? 0);

            // Crédito fiscal - usando la misma lógica que el stored procedure
            // El SP probablemente usa una lógica diferente, vamos a simplificar
            $creditoFiscalResult = \DB::connection($db_country)->select(
                "SELECT ISNULL(SUM(iva), 0) as Total
                 FROM compras (nolock)
                 WHERE IDUsuario = ?
                 AND Iva > 0
                 AND Fecha >= ? AND Fecha <= ?
                 AND tipo NOT IN ('COT', 'NCT')",
                [$user_id, $fechaDesde, $fechaHasta]
            );
            $creditoFiscal = abs((float) ($creditoFiscalResult[0]->Total ?? 0));

            // Log detallado para debug
            \Log::info('VAT Position - Debug Crédito fiscal', [
                'user_id' => $user_id,
                'IDMonedaDefecto' => $IDMonedaDefecto,
                'fecha_desde' => $fechaDesde,
                'fecha_hasta' => $fechaHasta,
                'credito_fiscal_raw' => $creditoFiscalResult[0]->Total ?? 0,
                'credito_fiscal_abs' => $creditoFiscal
            ]);

            // Consulta adicional para ver qué registros está encontrando
            $debugCompras = \DB::connection($db_country)->select(
                "SELECT Tipo, iva, TipoDeCambio, IDMoneda, Fecha,
                 CASE WHEN Tipo IN ('NCA','NCB','NCC','NCE','NCM')
                     THEN (CASE WHEN IDMoneda = ? 
                         THEN (iva) * -1 
                         ELSE (iva) * TipoDeCambio * -1 
                         END)
                     ELSE (CASE WHEN IDMoneda = ? 
                         THEN (iva)  
                         ELSE (iva) * TipoDeCambio 
                         END)
                     END as CalculoIndividual
                 FROM compras (nolock)
                 WHERE IDUsuario = ?
                 AND Iva > 0
                 AND Fecha >= ? AND Fecha <= ?
                 AND tipo NOT IN ('COT', 'NCT')
                 ORDER BY Fecha DESC",
                [$IDMonedaDefecto, $IDMonedaDefecto, $user_id, $fechaDesde, $fechaHasta]
            );
            \Log::info('VAT Position - Debug registros compras con cálculos individuales', [
                'user_id' => $user_id,
                'registros_count' => count($debugCompras),
                'registros' => $debugCompras,
                'suma_manual' => array_sum(array_column($debugCompras, 'CalculoIndividual'))
            ]);

            // Percepciones de IVA - usando solo PercepcionIva por ahora
            $percepcionesResult = \DB::connection($db_country)->select(
                "SELECT ISNULL(SUM(
                    CASE WHEN Tipo IN ('NCA','NCB','NCC','NCE','NCM')
                        THEN (CASE WHEN IDMoneda = ? 
                            THEN (PercepcionIva) * -1 
                            ELSE (PercepcionIva) * TipoDeCambio * -1 
                            END)
                        ELSE (CASE WHEN IDMoneda = ? 
                            THEN (PercepcionIva)  
                            ELSE (PercepcionIva) * TipoDeCambio 
                            END)
                        END), 0) * -1 as Total
                 FROM compras (nolock)
                 WHERE IDUsuario = ?
                 AND PercepcionIva > 0
                 AND Fecha >= ? AND Fecha <= ?
                 AND tipo NOT IN ('COT', 'NCT')",
                [$IDMonedaDefecto, $IDMonedaDefecto, $user_id, $fechaDesde, $fechaHasta]
            );
            $percepcionesIva = abs((float) ($percepcionesResult[0]->Total ?? 0));

            // Retenciones de IVA - replicando exactamente la lógica del stored procedure
            $retencionesResult = \DB::connection($db_country)->select(
                "SELECT ISNULL(SUM(
                    CASE WHEN c.Tipo IN ('NCA','NCB','NCC','NCE','NCM')
                        THEN (CASE WHEN IDMoneda = ? 
                            THEN (cr.Importe) * -1 
                            ELSE (cr.Importe) * -1 
                            END)
                        ELSE (CASE WHEN c.IDMoneda = ? 
                            THEN (cr.Importe)  
                            ELSE (cr.Importe) 
                            END)
                        END), 0) * -1 as Total
                 FROM cobranzas c
                 INNER JOIN CobranzasRetenciones cr ON cr.idcobranza = c.idcobranza
                 WHERE IDUsuario = ?
                 AND cr.Tipo = 'IVA'
                 AND FechaCobranza >= ? AND FechaCobranza <= ?
                 AND ((UPPER(c.Modo)='E' AND c.FechaCAE IS NOT NULL AND c.FechaCAE <> '') OR (UPPER(c.Modo)='T'))
                 AND c.Tipo NOT IN ('COT','NCT')",
                [$IDMonedaDefecto, $IDMonedaDefecto, $user_id, $fechaDesde, $fechaHasta]
            );
            $retencionesIva = abs((float) ($retencionesResult[0]->Total ?? 0));

            // Crear array de resultados en el formato esperado
            $results = [
                (object) ['Label' => 'Débito fiscal', 'Sumatoria' => $debitoFiscal],
                (object) ['Label' => 'Crédito fiscal', 'Sumatoria' => -$creditoFiscal],
                (object) ['Label' => 'Percepciones de IVA', 'Sumatoria' => -$percepcionesIva],
                (object) ['Label' => 'Retenciones de IVA', 'Sumatoria' => -$retencionesIva],
                (object) ['Label' => 'PosicionIVA', 'Sumatoria' => $debitoFiscal - $creditoFiscal - $percepcionesIva - $retencionesIva]
            ];

            \Log::info("VAT Position - Consulta SQL directa completada", [
                'user_id' => $user_id,
                'debito_fiscal' => $debitoFiscal,
                'credito_fiscal' => $creditoFiscal,
                'percepciones_iva' => $percepcionesIva,
                'retenciones_iva' => $retencionesIva
            ]);

            return $results;

        } catch (\Exception $e) {
            \Log::error('Error en consulta SQL directa: ' . $e->getMessage(), [
                'user_id' => $user_id,
                'db_country' => $db_country,
                'fecha_desde' => $fechaDesde,
                'fecha_hasta' => $fechaHasta
            ]);
            
            // Devolver valores por defecto si falla
            return [
                (object) ['Label' => 'Débito fiscal', 'Sumatoria' => 0],
                (object) ['Label' => 'Crédito fiscal', 'Sumatoria' => 0],
                (object) ['Label' => 'Percepciones de IVA', 'Sumatoria' => 0],
                (object) ['Label' => 'Retenciones de IVA', 'Sumatoria' => 0],
                (object) ['Label' => 'PosicionIVA', 'Sumatoria' => 0]
            ];
        }
    }
}