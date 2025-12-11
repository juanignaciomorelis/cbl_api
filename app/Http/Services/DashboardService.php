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


        foreach ($results->orderBy('FechaPrimerVencimiento','ASC')->take(5)->get() as $factura) {

            $data = new \stdClass();
            $data->ID = $factura->IDCompra;
            $data->Fecha = date("Y-m-d", strtotime($factura->Fecha));
            $data->FechaPrimerVencimiento = date("Y-m-d", strtotime($factura->FechaPrimerVencimiento));
            $data->RazonSocial = strtoupper($factura->persona->NombreFantansia == "" ? $factura->persona->RazonSocial : $factura->persona->NombreFantansia);
            $data->Numero = "{$factura->Tipo} {$factura->NroFactura}";
            $invoiceCurrencySymbol = isset($factura->moneda) && isset($factura->moneda->monedabase)
                ? $factura->moneda->monedabase->CodigoMoneda
                : $currencySymbol;
            $data->Currency = $invoiceCurrencySymbol;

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
            'total' => $results,
            'expired' => 500.0,
            'upcoming' => 700.0,
            'creditBalance' => 50.5
        ];

    }

    public function getSavingBanks(int $user_id, string $user_type, bool $is_additional, int $additional_id, string $plan_name, string $db_country)
    {
        
        if ($plan_name == "Lite") {
            return ['Error'];
        }
        
        $rol = [];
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

    public function salesVsBuys(int $user_id, string $user_type, bool $is_additional, int $additional_id, string $db_country, ?string $period = null)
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

        // Calcular fechas segun el periodo (usar last6Months por defecto para salesVsBuys)
        $defaultPeriod = !empty($period) ? $period : 'last6Months';
        $dateRange = $this->calculateDateRangeForPeriodSql($defaultPeriod);
        $startDate = $dateRange['start'];
        $endDate = $dateRange['end'];

        $comprobantesRepository = new ComprobantesRepositorySql($user_id, $db_country);
        $comprasRepository      = new ComprasRepository($user_id,$db_country);

        // Obtener datos segun el periodo (usar defaultPeriod para las comparaciones)
        if ($defaultPeriod === 'lastWeek') {
            // Obtener datos por dia (ultimos 7 dias)
            $salesIncome = $comprobantesRepository->salesVsBuysDays($moneda->IDMoneda, $startDate, $endDate);
            $buysExpense = $comprasRepository->salesVsBuysDays($moneda->IDMoneda, $startDate, $endDate);
            $formattedSales = $comprobantesRepository->formatDaysData($salesIncome, $startDate, $endDate, $db_country);
            $formattedBuys = $comprobantesRepository->formatDaysData($buysExpense, $startDate, $endDate, $db_country);
        } elseif ($defaultPeriod === 'currentMonth') {
            // Obtener datos por semana (semanas del mes)
            $salesIncome = $comprobantesRepository->salesVsBuysWeeks($moneda->IDMoneda, $startDate, $endDate);
            $buysExpense = $comprasRepository->salesVsBuysWeeks($moneda->IDMoneda, $startDate, $endDate);
            $formattedSales = $comprobantesRepository->formatWeeksData($salesIncome, $startDate, $endDate, $db_country);
            $formattedBuys = $comprobantesRepository->formatWeeksData($buysExpense, $startDate, $endDate, $db_country);
        } else {
            // Obtener datos por mes (comportamiento por defecto)
            $salesIncome = $comprobantesRepository->salesVsBuys($moneda->IDMoneda, $startDate, $endDate);
            $buysExpense = $comprasRepository->salesVsBuys($moneda->IDMoneda, $startDate, $endDate);
            $formattedSales = $comprobantesRepository->formatPeriodData($salesIncome, $startDate, $endDate, $db_country);
            $formattedBuys = $comprobantesRepository->formatPeriodData($buysExpense, $startDate, $endDate, $db_country);
        }

        return [
            [
                'name' => "Ventas",
                'data' => $formattedSales
            ],
            [
                'name' => "Compras",
                'data' => $formattedBuys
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
        
        $currentMonthTotal = $comprobantes_repository->getTotalCurrentMonthUnits($IDMoneda);

        $previousMonthTotal = $comprobantes_repository->getTotalPreviousMonthUnits($IDMoneda);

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
     * Calcular fechas de inicio y fin segun el periodo (SQL Server)
     *
     * @param string|null $period
     * @return array
     */
    private function calculateDateRangeForPeriodSql(?string $period): array
    {
        if (empty($period)) {
            // Por defecto: semana anterior
            $lastMonday = new \DateTime('last week monday');
            $lastSunday = new \DateTime('last week sunday');
            return [
                'start' => $lastMonday->format('Y-m-d 00:00:00'),
                'end' => $lastSunday->format('Y-m-d 23:59:59')
            ];
        }

        switch ($period) {
            case 'lastWeek':
                // Semana anterior cerrada (lunes a domingo)
                $lastMonday = new \DateTime('last week monday');
                $lastSunday = new \DateTime('last week sunday');
                return [
                    'start' => $lastMonday->format('Y-m-d 00:00:00'),
                    'end' => $lastSunday->format('Y-m-d 23:59:59')
                ];

            case 'currentMonth':
                // Todos los dias del mes en curso
                $firstDay = new \DateTime('first day of this month');
                $lastDay = new \DateTime('last day of this month');
                return [
                    'start' => $firstDay->format('Y-m-d 00:00:00'),
                    'end' => $lastDay->format('Y-m-d 23:59:59')
                ];

            case 'last3Months':
                // Mes en curso y los 2 anteriores mas (total 3 meses)
                // Ejemplo: si estamos en nov 2025, debe ser: sep 2025, oct 2025, nov 2025
                $now = new \DateTime();
                $currentYear = (int)$now->format('Y');
                $currentMonth = (int)$now->format('m');
                
                // Calcular mes de inicio (2 meses atras)
                $startMonth = $currentMonth - 2;
                $startYear = $currentYear;
                if ($startMonth <= 0) {
                    $startMonth += 12;
                    $startYear -= 1;
                }
                
                $firstDay = new \DateTime(sprintf('%04d-%02d-01', $startYear, $startMonth));
                $lastDay = new \DateTime('last day of this month');
                
                return [
                    'start' => $firstDay->format('Y-m-d 00:00:00'),
                    'end' => $lastDay->format('Y-m-d 23:59:59')
                ];

            case 'last6Months':
                // Mes actual y 5 meses para atras (total 6 meses)
                $now = new \DateTime();
                $currentYear = (int)$now->format('Y');
                $currentMonth = (int)$now->format('m');
                
                // Calcular mes de inicio (5 meses atras)
                $startMonth = $currentMonth - 5;
                $startYear = $currentYear;
                if ($startMonth <= 0) {
                    $startMonth += 12;
                    $startYear -= 1;
                }
                
                $firstDay = new \DateTime(sprintf('%04d-%02d-01', $startYear, $startMonth));
                $lastDay = new \DateTime('last day of this month');
                
                return [
                    'start' => $firstDay->format('Y-m-d 00:00:00'),
                    'end' => $lastDay->format('Y-m-d 23:59:59')
                ];

            case 'currentYear':
                // El anio en curso
                $firstDay = new \DateTime('first day of January this year');
                $lastDay = new \DateTime('last day of December this year');
                return [
                    'start' => $firstDay->format('Y-m-d 00:00:00'),
                    'end' => $lastDay->format('Y-m-d 23:59:59')
                ];

            default:
                // Por defecto: semana anterior
                $lastMonday = new \DateTime('last week monday');
                $lastSunday = new \DateTime('last week sunday');
                return [
                    'start' => $lastMonday->format('Y-m-d 00:00:00'),
                    'end' => $lastSunday->format('Y-m-d 23:59:59')
                ];
        }
    }

    /**
     * Obtener ranking de clientes (SQL Server)
     *
     * @param int $user_id
     * @param string $db_country
     * @param int $limit
     * @param string|null $period
     * @return array
     */
    public function getCustomersRankingSql(int $user_id, string $db_country, int $limit = 5, ?string $period = null): array
    {
        $comprobantes_repository = new ComprobantesRepositorySql($user_id, $db_country);

        // Calcular fechas segun el periodo (usar lastWeek por defecto para customersRanking)
        $defaultPeriod = !empty($period) ? $period : 'lastWeek';
        $dateRange = $this->calculateDateRangeForPeriodSql($defaultPeriod);
        $startDate = $dateRange['start'];
        $endDate = $dateRange['end'];

        $rankingData = $comprobantes_repository->getCustomersRanking($startDate, $endDate, $limit);

        $formattedResult = [];
        foreach ($rankingData as $row) {
            $formattedResult[] = [
                'customer' => (string) $row->RazonSocial,
                'total' => (float) round($row->ImporteTotal, 6),
                'totalProduct' => (int) $row->Cantidad
            ];
        }

        // Formatear el rango de fechas
        $dateRangeFormatted = $this->formatDateRange($startDate, $endDate);

        return [
            'items' => $formattedResult,
            'dateRange' => $dateRangeFormatted
        ];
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
        return $lastWeekMonday->format('Y-m-d 00:00:00');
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
        return $lastWeekSunday->format('Y-m-d 23:59:59');
    }

    /**
     * Formatear rango de fechas como DD/MM al DD/MM
     *
     * @param string $startDate
     * @param string $endDate
     * @return string
     */
    private function formatDateRange(string $startDate, string $endDate): string
    {
        try {
            // Extraer solo la fecha (sin hora) si viene con hora
            $startDateOnly = explode(' ', $startDate)[0];
            $endDateOnly = explode(' ', $endDate)[0];
            
            // Validar que las fechas no estén vacías
            if (empty($startDateOnly) || empty($endDateOnly)) {
                return 'N/A';
            }
            
            $start = new \DateTime($startDateOnly);
            $end = new \DateTime($endDateOnly);
            
            return $start->format('d/m') . ' al ' . $end->format('d/m');
        } catch (\Exception $e) {
            // En caso de error, devolver un formato por defecto
            return 'N/A';
        }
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

            $fechaDesdeStr = $fechaDesde->format('Y-m-d 00:00:00');
            $fechaHastaStr = $fechaHasta->format('Y-m-d 23:59:59');

            $results = \DB::connection($db_country)->select(
                "SET NOCOUNT ON; EXEC [dbo].[RptIvaPosicion] ?, ?, ?",
                [$fechaDesdeStr, $fechaHastaStr, $user_id]
            );

            $debitoFiscal = 0;
            $creditoFiscal = 0;
            $percepcionesIva = 0;
            $retencionesIva = 0;
            $posicionIva = 0;

            foreach ($results as $row) {
                $label = $row->Label ?? '';
                $sumatoria = (float) ($row->Sumatoria ?? 0);

                switch ($label) {
                    case 'Débito fiscal':
                        $debitoFiscal = $sumatoria;
                        break;
                    case 'Crédito fiscal':
                        $creditoFiscal = $sumatoria;
                        break;
                    case 'Percepciones de IVA':
                        $percepcionesIva = $sumatoria;
                        break;
                    case 'Retenciones de IVA':
                        $retencionesIva = $sumatoria;
                        break;
                    case 'PosicionIVA':
                        $posicionIva = $sumatoria;
                        break;
                }
            }

            $salesVat = $debitoFiscal;
            $buysVat = $creditoFiscal + $percepcionesIva + $retencionesIva;

        return [
            'salesVat' => round($salesVat, 2),
            'buysVat' => round($buysVat, 2),
            'totalVat' => round($posicionIva, 2),
        ];
    }

    /**
     * Obtener ventas por canal (SQL Server) - para países distintos de Argentina
     *
     * @param int $user_id
     * @param string $period
     * @param string $channelsId
     * @param string $db_country
     * @return array
     */
    public function getSalesByChannelSql(int $user_id, string $period, string $channelsId, string $db_country): array
    {
        try {
            $dateRange = $this->calculateDateRangeForPeriodSql($period);
            $fechaDesde = $dateRange['start'];
            $fechaHasta = $dateRange['end'];

            $isTop5Mode = ($channelsId === '1');
            $integracionesArray = [];
            
            if (!empty($channelsId) && !$isTop5Mode) {
                $integracionesArray = array_map('trim', explode(',', $channelsId));
                $integracionesArray = array_filter($integracionesArray, function($id) {
                    return !empty($id) && is_numeric($id);
                });
                $integracionesArray = array_map('intval', $integracionesArray);
            }

            $isApp = (in_array(2, $integracionesArray, true) || $isTop5Mode) ? 1 : 0;
            $isPos = (in_array(3, $integracionesArray, true) || $isTop5Mode) ? 1 : 0;


            // Mapear IDs de filtro a IDIntegracion de SQL:
            // Filtro ID 2 (App) → SQL IDIntegracion 0
            // Filtro ID 3 (PDV) → SQL IDIntegracion 1
            // Otros filtros → SQL IDIntegracion = filtro ID
            $integracionesMapped = [];
            if (!empty($integracionesArray)) {
                $integracionesMapped = array_map(function($id) {
                    if ($id == 2) return 0; // App
                    if ($id == 3) return 1; // PDV
                    return $id; // Otros IDs se mantienen igual
                }, $integracionesArray);
                // Remover duplicados y valores null después del mapeo
                $integracionesMapped = array_values(array_filter(array_unique($integracionesMapped), function($id) {
                    return $id !== null && is_numeric($id);
                }));
            }

            // Construir la parte del INSERT para la tabla variable
            $integracionesTableVar = '';
            if (!empty($integracionesMapped)) {
                $integracionesValues = array_map(function($id) {
                    return "(" . (int)$id . ")";
                }, $integracionesMapped);
                $integracionesTableVar = 'INSERT INTO @V_Integraciones VALUES ' . implode(', ', $integracionesValues) . ';';
            }

            // Sanitizar fechas para evitar inyección SQL
            $fechaDesdeEscaped = str_replace("'", "''", $fechaDesde);
            $fechaHastaEscaped = str_replace("'", "''", $fechaHasta);

            $query = "
                SET NOCOUNT ON;
                DECLARE @V_IDUsuario INT = " . (int)$user_id . ";
                DECLARE @FechaDesde DATETIME = '" . $fechaDesdeEscaped . "';
                DECLARE @FechaHasta DATETIME = '" . $fechaHastaEscaped . "';
                DECLARE @V_IncluirApp BIT = " . (int)$isApp . ";
                DECLARE @V_IncluirPDV BIT = " . (int)$isPos . ";
                DECLARE @V_Integraciones TABLE (IDIntegracion BIGINT);
                
                {$integracionesTableVar}
                
                ;WITH Datos AS (
                    SELECT
                        c.IDComprobante,
                        c.Tipo,
                        c.IDMoneda,
                        c.TipoDeCambio,
                        CASE
                            WHEN @V_IncluirPDV = 1 AND c.IDOrigenPos IS NOT NULL THEN 1
                            WHEN @V_IncluirApp = 1 AND c.IDIntegracion IS NULL THEN 0
                            ELSE ISNULL(c.IDIntegracion, 0)
                        END AS IDIntegracion,
                        CASE WHEN @V_IncluirApp = 1 AND c.IDIntegracion IS NULL THEN 1 ELSE 0 END AS EsApp,
                        CASE WHEN @V_IncluirPDV = 1 AND c.IDOrigenPos IS NOT NULL THEN 1 ELSE 0 END AS EsPos,
                        dbo.ObtenerImporteTotalMonedaDelRpt(
                            @V_IDUsuario,
                            CASE 
                                WHEN LEFT(c.Tipo, 2) <> 'NC'
                                    THEN CAST((cd.PrecioUnitario * (1 - (ISNULL(cd.Bonificacion, 0) / 100))) * cd.Cantidad AS DECIMAL(18,10))
                                ELSE CAST((cd.PrecioUnitario * (1 - (ISNULL(cd.Bonificacion, 0) / 100))) * cd.Cantidad AS DECIMAL(18,10)) * -1
                            END,
                            c.TipoDeCambio,
                            m.IDMoneda,
                            c.IDMoneda,
                            m.IDMoneda
                        ) *
                        CASE WHEN c.Tipo IN ('NCA','NCB','NCC','NCT','NCE','NCM') THEN -1 ELSE 1 END
                        AS ImporteTotalBruto
                    FROM Comprobantes c
                    INNER JOIN Monedas m ON m.IDUsuario = c.IDUsuario AND m.PorDefecto = 1
                    LEFT JOIN OrigenPos o ON o.ID = c.IDOrigenPos
                    LEFT JOIN ComprobantesDetalle cd ON cd.IDComprobante = c.IDComprobante
                    WHERE
                        c.IDUsuario = @V_IDUsuario
                        AND c.FechaAlta < GETDATE()
                        AND c.FechaComprobante BETWEEN @FechaDesde AND @FechaHasta
                        AND (
                            NOT EXISTS(SELECT 1 FROM @V_Integraciones)
                            OR EXISTS(SELECT 1 FROM @V_Integraciones v WHERE v.IDIntegracion = c.IDIntegracion)
                            OR (@V_IncluirApp = 1 AND c.IDIntegracion IS NULL)
                            OR (@V_IncluirPDV = 1 AND c.IDOrigenPos IS NOT NULL)
                        )
                        AND NOT (@V_IncluirPDV = 0 AND c.IDOrigenPos IS NOT NULL)
                )
                , Parametros AS (
                    SELECT
                        IDIntegracion,
                        MAX(CASE WHEN Clave = 'Email' THEN Valor END) AS Email,
                        MAX(CASE WHEN Clave = 'AccountName' THEN Valor END) AS AccountName,
                        MAX(CASE WHEN Clave = 'Nickname' THEN Valor END) AS Nickname
                    FROM ParametrosIntegracion
                    WHERE IDIntegracion IN (
                        SELECT DISTINCT IDIntegracion
                        FROM Integraciones
                        WHERE IDUsuario = @V_IDUsuario
                    )
                    GROUP BY IDIntegracion
                )
                , IntegracionesFiltradas AS (
                    SELECT i.IDIntegracion, i.Tipo
                    FROM Integraciones i
                    WHERE
                        i.IDUsuario = @V_IDUsuario
                        AND (
                            NOT EXISTS(SELECT 1 FROM @V_Integraciones)
                            OR EXISTS(SELECT 1 FROM @V_Integraciones v WHERE v.IDIntegracion = i.IDIntegracion)
                        )
                        AND i.FechaEliminacion IS NULL
                    UNION ALL
                    SELECT 0, 'App' WHERE @V_IncluirApp = 1
                    UNION ALL
                    SELECT 1, 'PDV' WHERE @V_IncluirPDV = 1
                )
                SELECT TOP 5
                    i.Tipo,
                    CASE
                        WHEN i.Tipo = 'PDV' THEN 'Punto de venta'
                        WHEN i.Tipo = 'App' THEN 'Web'
                        ELSE LTRIM(RTRIM(ISNULL(p.Nickname, '')))
                    END AS Nickname,
                    LTRIM(RTRIM(ISNULL(p.Email, ''))) AS Email,
                    LTRIM(RTRIM(ISNULL(p.AccountName, ''))) AS AccountName,
                    SUM(ISNULL(d.ImporteTotalBruto, 0)) AS ImporteTotalBruto,
                    i.IDIntegracion
                FROM IntegracionesFiltradas i
                LEFT JOIN Datos d ON d.IDIntegracion = i.IDIntegracion
                LEFT JOIN Parametros p ON p.IDIntegracion = i.IDIntegracion
                GROUP BY i.Tipo, ISNULL(p.Nickname,''), ISNULL(p.Email,''), ISNULL(p.AccountName,''), i.IDIntegracion
                ORDER BY SUM(ISNULL(d.ImporteTotalBruto, 0)) DESC;
            ";

            // Ejecutar la query usando DB::unprepared() para manejar múltiples declaraciones
            // Luego obtener los resultados del último SELECT
            try {
                $pdo = \DB::connection($db_country)->getPdo();
                $pdo->setAttribute(\PDO::ATTR_EMULATE_PREPARES, true);
                
                // Ejecutar la query completa
                $stmt = $pdo->prepare($query);
                $stmt->execute();
                
                // Obtener todos los rowsets y quedarnos con el último (que contiene el SELECT)
                $results = [];
                do {
                    $rows = $stmt->fetchAll(\PDO::FETCH_OBJ);
                    // Solo considerar rowsets que tienen datos y las columnas esperadas
                    if (!empty($rows) && isset($rows[0]) && (property_exists($rows[0], 'Tipo') || property_exists($rows[0], 'IDIntegracion'))) {
                        $results = $rows;
                    }
                } while ($stmt->nextRowset());
                
                // Si no se obtuvieron resultados, intentar obtenerlos directamente
                if (empty($results)) {
                    $stmt->execute();
                    $allRows = $stmt->fetchAll(\PDO::FETCH_OBJ);
                    // Filtrar solo los que tienen las columnas esperadas del SELECT
                    foreach ($allRows as $row) {
                        if (property_exists($row, 'Tipo') || property_exists($row, 'IDIntegracion')) {
                            $results[] = $row;
                        }
                    }
                }
            } catch (\PDOException $e) {
                // Si nextRowset() no está disponible o falla, usar método alternativo
                try {
                    // Usar DB::unprepared() y luego una query SELECT separada
                    \DB::connection($db_country)->unprepared($query);
                    
                    // Ejecutar solo el SELECT final (las variables ya están declaradas)
                    // Pero esto no funcionará porque las variables no persisten
                    // Mejor usar el método raw de PDO con SET NOCOUNT ON
                    $pdo = \DB::connection($db_country)->getPdo();
                    $pdo->setAttribute(\PDO::ATTR_EMULATE_PREPARES, true);
                    $stmt = $pdo->query($query);
                    $results = $stmt->fetchAll(\PDO::FETCH_OBJ);
                } catch (\Exception $e2) {
                    \Log::error('Error en getSalesByChannelSql query', [
                        'user_id' => $user_id,
                        'period' => $period,
                        'channelsId' => $channelsId,
                        'integracionesArray' => $integracionesArray,
                        'integracionesMapped' => $integracionesMapped,
                        'error' => $e2->getMessage(),
                        'query' => substr($query, 0, 1000)
                    ]);
                    throw new \App\Exceptions\ContabiliumException('INTERNAL_CODE_ERROR');
                }
            } catch (\Exception $e) {
                \Log::error('Error en getSalesByChannelSql query', [
                    'user_id' => $user_id,
                    'period' => $period,
                    'channelsId' => $channelsId,
                    'integracionesArray' => $integracionesArray,
                    'integracionesMapped' => $integracionesMapped,
                    'error' => $e->getMessage(),
                    'query' => substr($query, 0, 1000)
                ]);
                throw new \App\Exceptions\ContabiliumException('INTERNAL_CODE_ERROR');
            }

            $items = [];
            $total = 0;
            
            foreach ($results as $row) {
                $idIntegracion = (int)($row->IDIntegracion ?? 0);
                $importeTotalNeto = (float)($row->ImporteTotalBruto ?? 0);
                
                $tipo = trim($row->Tipo ?? '');
                $email = trim($row->Email ?? '');
                $nickname = trim($row->Nickname ?? '');
                $accountName = trim($row->AccountName ?? '');
                
                if ($tipo === 'App' || $idIntegracion === 0) {
                    $name = 'App - Web';
                } elseif ($tipo === 'PDV' || $idIntegracion === 1) {
                    $name = 'PDV - Punto de venta';
                } else {
                    $name = "#{$idIntegracion}";
                    
                    if (!empty($email)) {
                        $name .= " - {$email}";
                    }
                    
                    $nameOrAccount = !empty($nickname) ? $nickname : $accountName;
                    if (!empty($nameOrAccount)) {
                        $name .= " {$nameOrAccount}";
                    }
                }

                if (!$isTop5Mode && !empty($integracionesArray)) {
                    $shouldInclude = ($idIntegracion === 0 && in_array(2, $integracionesArray)) 
                        || ($idIntegracion === 1 && in_array(3, $integracionesArray))
                        || ($idIntegracion !== 0 && $idIntegracion !== 1 && in_array($idIntegracion, $integracionesArray));
                    if (!$shouldInclude) continue;
                }

                $items[] = [
                    'id' => $idIntegracion,
                    'name' => $name,
                    'total' => round($importeTotalNeto, 2)
                ];
                $total += $importeTotalNeto;
            }

            $total = round($total, 2);
            array_walk($items, function(&$item) use ($total) {
                $item['percent'] = round($total > 0 ? ($item['total'] / $total) * 100 : 0, 2);
            });
            usort($items, fn($a, $b) => $b['total'] <=> $a['total']);

            if ($isTop5Mode) {
                $items = array_slice($items, 0, 5);
            }

            return ['items' => $items, 'total' => $total];
        } catch (\App\Exceptions\ContabiliumException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new \App\Exceptions\ContabiliumException('INTERNAL_CODE_ERROR');
        }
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
            return false;
        }
    }

    /**
     * Obtener integraciones para el filtro del dashboard (SQL Server)
     *
     * @param int $user_id
     * @param string $db_country
     * @return array
     */
    public function getIntegrationsForFilter(int $user_id, string $db_country): array
    {
        // Obtener integraciones
        $integrationsQuery = "
            SELECT 
                i.IDIntegracion as id,
                i.Tipo as type,
                MAX(CASE WHEN pi1.Clave = 'email' THEN pi1.Valor END) AS email,
                MAX(CASE WHEN pi1.Clave = 'nickname' THEN pi1.Valor END) AS nickname,
                MAX(CASE WHEN pi1.Clave = 'account name' THEN pi1.Valor END) AS accountName
            FROM Integraciones i
            INNER JOIN ParametrosIntegracion pi1 
                ON i.IDIntegracion = pi1.IDIntegracion
            WHERE 
                i.IDUsuario = ?
                AND i.FechaEliminacion IS NULL
            GROUP BY 
                i.IDIntegracion,
                i.Tipo
        ";

        $integrations = \DB::connection($db_country)->select($integrationsQuery, [$user_id]);

        $channels = [];
        foreach ($integrations as $integration) {
            $idIntegracion = (int)($integration->id ?? 0);
            $tipo = trim($integration->type ?? '');
            $email = trim($integration->email ?? '');
            $nickname = trim($integration->nickname ?? '');
            $accountName = trim($integration->accountName ?? '');
            
            if ($tipo === 'App' || $idIntegracion === 0) {
                $name = 'App - Web';
            } elseif ($tipo === 'PDV' || $idIntegracion === 1) {
                $name = 'PDV - Punto de venta';
            } else {
                $name = "#{$idIntegracion}";
                
                if (!empty($email)) {
                    $name .= " - {$email}";
                }
                
                $nameOrAccount = !empty($nickname) ? $nickname : $accountName;
                if (!empty($nameOrAccount)) {
                    $name .= " {$nameOrAccount}";
                }
            }

            $channels[] = [
                'id' => $idIntegracion,
                'name' => $name,
            ];
        }

        return $channels;
    }

    /**
     * Obtener canales de ventas para el filtro del dashboard
     *
     * @param int $user_id
     * @param string $db_country
     * @return array
     */
    public function getSalesChannelFilter(int $user_id, string $db_country): array
    {
        $channels = [];

        // 1. Siempre agregar Mayores ventas
        $channels[] = [
            'id' => 1,
            'name' => 'Predeterminado - Top 5 de ventas',
        ];

        // 2. Obtener integraciones
        $integrations = $this->getIntegrationsForFilter($user_id, $db_country);
        $channels = array_merge($channels, $integrations);

        // 3. Obtener PDV (Punto de Venta) si tiene addin activo
        $addinQuery = "
            SELECT TOP 1
                a.IDAddin AS id,
                a.Nombre AS name
            FROM Addins a
            INNER JOIN UsuarioAddins ua 
                ON a.IDAddin = ua.IDAddin
            WHERE 
                ua.IDUsuario = ?
                AND a.IDAddin = 23
                AND ua.FechaHasta > GETDATE()
        ";

        $addin = \DB::connection($db_country)->select($addinQuery, [$user_id]);

        if (!empty($addin)) {
            $channels[] = [
                'id' => 3,
                'name' => 'PDV - Punto de venta'
            ];
        }

        // 4. Siempre agregar App
        $channels[] = [
            'id' => 2,
            'name' => 'App - Web',
        ];

        // 5. Si el total es mayor a 10, agregar "Otros"
        if (count($channels) > 10) {
            $channels[] = [
                'id' => 3,
                'name' => 'Otros - Resto de canales',
            ];
        }

        return $channels;
    }

    /**
     * Obtener stock mínimo (SQL Server) - para países distintos de Argentina
     *
     * @param int $user_id
     * @param string $db_country
     * @return array
     */
    public function getMinimumStockSql(int $user_id, string $db_country): array
    {
        try {
            $query = "
                SELECT
                    Tipo,
                    COUNT(*) AS TotalProducts,
                    SUM(CASE WHEN StockDisponible <= StockMinimo THEN 1 ELSE 0 END) AS TotalMinimunStock
                FROM
                (
                    SELECT
                        c.Tipo,
                        c.Codigo,
                        c.Nombre,
                        s.Stock,
                        (s.Stock - ISNULL(s.Reserva, 0)) AS StockDisponible,
                        s.StockMinimo
                    FROM Conceptos AS c
                    INNER JOIN StockConceptos AS s
                        ON s.IDConcepto = c.IDConcepto
                    WHERE 
                        c.IDUsuario = ?
                        AND c.Tipo IN ('P', 'C')
                        AND s.StockMinimo > 0
                        AND c.Estado = 'A'
                ) AS sub
                GROUP BY Tipo
                ORDER BY Tipo ASC;
            ";

            $results = \DB::connection($db_country)->select($query, [$user_id]);

            $totalProducts = 0;
            $totalCombos = 0;

            // Procesar resultados
            foreach ($results as $row) {
                if ($row->Tipo === 'P') {
                    $totalProducts = (int) $row->TotalMinimunStock;
                } elseif ($row->Tipo === 'C') {
                    $totalCombos = (int) $row->TotalMinimunStock;
                }
            }

            return [
                'totalProducts' => $totalProducts,
                'totalCombos' => $totalCombos
            ];
        } catch (\Exception $e) {
            \Log::error('Error en getMinimumStockSql: ' . $e->getMessage(), [
                'user_id' => $user_id,
                'db_country' => $db_country
            ]);
            throw new \App\Exceptions\ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

}