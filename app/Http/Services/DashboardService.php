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

    public function getPendingBills(int $user_id, bool $is_additional, string $user_type, string $db_country)
    {
        if ($is_additional && $user_type != "A") {

            $rol = RolesUsuariosAdicionales::on($db_country)->select('IDRol')->where('IDUsuarioAdicional', $user_id)->pluck('IDRol');
            $rol = json_decode($rol, true);

            if (
                !in_array(SELF::ROL_PROVIDERS_SALES, $rol) ||
                !in_array(SELF::ROL_CUSTOMERS_SALES, $rol) ||
                !in_array(SELF::ROL_REPORTS, $rol)
            ) {
                return response(null, 403);
            }
        }

        if ($is_additional) 
        {
            $user_id  = UsuariosAdicionales::on($db_country)
                            ->select('IDUsuario')
                            ->where('IDUsuarioAdicional', $user_id)
                            ->first()->IDUsuario;

            $moneda = Monedas::on($db_country)->where('IDUsuario', $user_id)->where('PorDefecto', 1)->first();
        } else {
            $moneda = Monedas::on($db_country)->where('IDUsuario', $user_id)->where('PorDefecto', 1)->first();
        }

        $compras_repository = new ComprasRepository($user_id, $db_country);
        $results = $compras_repository->getPendingBillsBuilder();

        $pendingBills = new \stdClass();
        $pendingBills->Items = array();
        $pendingBills->TotalItems = $results->count();

        $currencySymbol = MonedaBaseRepository::getSymbol($db_country, $moneda->IDMonedaBase);

        foreach ($results->orderBy('Fecha','DESC')->take(5)->get() as $factura) {

            $data = new \stdClass();
            $data->ID = $factura->IDCompra;
            $data->Fecha = date("d/m/Y", strtotime($factura->Fecha));
            $data->RazonSocial = strtoupper($factura->persona->NombreFantansia == "" ? $factura->persona->RazonSocial : $factura->persona->NombreFantansia);
            $data->Numero = "{$factura->Tipo} {$factura->NroFactura}";
            $data->Currency = $currencySymbol;

            $data->ImporteTotalNeto = $db_country == "cl" ? (float) round($factura->Saldo,0) : (float) round($factura->Saldo,2);
            array_push($pendingBills->Items, $data);
        }

        return $pendingBills;
    }


    public function getPendingPayment(int $user_id, bool $is_additional, string $user_type, string $db_country)
    { 
        if ($is_additional && $user_type != "A") {

            $rol = RolesUsuariosAdicionales::on($db_country)->select('IDRol')->where('IDUsuarioAdicional', $user_id)->pluck('IDRol');
            $rol = json_decode($rol, true);

            if (!in_array(SELF::ROL_CUSTOMERS_SALES, $rol)){
                return ['Error'];
            }
        }

        if ($is_additional) 
        {
            $user_id  = UsuariosAdicionales::on($db_country)
                            ->select('IDUsuario')
                            ->where('IDUsuarioAdicional', $user_id)
                            ->first()->IDUsuario;

            $moneda = Monedas::on($db_country)->where('IDUsuario', $user_id)->where('PorDefecto', 1)->first();
        } else {
            $moneda = Monedas::on($db_country)->where('IDUsuario', $user_id)->where('PorDefecto', 1)->first();
        }

        $currencySymbol = MonedaBaseRepository::getSymbol($db_country, $moneda->IDMonedaBase);

        $comprobantes_repository = new ComprobantesRepositorySql($user_id, $db_country);

        $results = $comprobantes_repository->getPendingPayment();

        $results = $db_country == "cl" ? (float)(round($results,0)) : (float)(round($results,2));

        $response = [
            'pendingPayment' => ['pendingPayment' => $results,
            'Currency' => $currencySymbol]
        ];

        return $response;        

    }

    public function getSavingBanks(int $user_id, string $user_type, bool $is_additional, string $plan_name, string $db_country)
    {
        
        if ($plan_name == "Lite") {
            return ['Error'];
        }
        
        if ($is_additional && $user_type === "B") {
            $rol = RolesUsuariosAdicionales::on($db_country)->select('IDRol')->where('IDUsuarioAdicional', $user_id)->pluck('IDRol');
            $rol = json_decode($rol, true);
        }

        if ($is_additional && $user_type != "A") 
        {
            if (empty($rol) || !in_array(SELF::ROL_TREASURY, $rol)) 
            {
                return ['Error'];
            }

        }         

        $user = $user_id;
        $keyBank = [];
        if ($is_additional) 
        {
            $user  = UsuariosAdicionales::on($db_country)
                            ->select('IDUsuario')
                            ->where('IDUsuarioAdicional', $user_id)
                            ->first()->IDUsuario;

            $bankAdditionalUser = new CajasUsuariosAdicionalesRepository($user_id, $db_country);
            $banksList = $bankAdditionalUser->getSavingBanks();
            
            foreach ($banksList as $bank) {
                $keyBank[] = $bank->IDCaja;
            }
        }

        $cajas_repository = new CajasRepository($user, $db_country);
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
            $data->Total = $this->getTotalFromSavingBank($user, $savingBank->IDCaja, $savingBank->moneda->IDMoneda, $db_country);
            array_push($savingBanks, $data);
        }

        return $savingBanks;
    }

    public function getChangeType(int $userId, string $db_country) {

        /*if ($isAdditional) 
        {
            $userId = 
                UsuariosAdicionales::on($db_country)
                    ->select('IDUsuario')
                    ->where('IDUsuarioAdicional', $user_id)
                    ->first()->IDUsuario;
        } else 
        {
            $userId = $user_id;
        }*/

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
        //$updateIntegrations = $request->updateIntegrations

        /*if ($isAdditional) 
        {
            $userId = 
                UsuariosAdicionales::on($dbCountry)
                    ->select('IDUsuario')
                    ->where('IDUsuarioAdicional', $userID)
                    ->first()->IDUsuario;
        } else 
        {
            $userId = $userID;
        }*/

        try {
            $confUserRepository = new ConfiguracionUsuarioRepository($userId, $dbCountry);
            $currentChangeType = $confUserRepository->getChangeType();

            if(is_null($currentChangeType)) {
                //si no existe lo creo
                $confUserRepository->createChangeType($changeTypeValue);
            } else {
                //si existe lo actualizo
                $confUserRepository->updateChangeType($currentChangeType, $changeTypeValue);
            }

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

    public function getNotifications(int $user_id, bool $is_additional, string $db_country) {

        $pagosplanes_repository = new PlanesPagosRepository($user_id, $db_country);

        if($is_additional) {
            $user_id = (int) UsuarioView::on($db_country)->where('IDUsuarioAdicional', $user_id)->first()->IDUsuario;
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


    public function ComparativeSales(int $user_id, string $user_type, bool $is_additional, string $db_country)
    {
        if ($is_additional && $user_type == "B") {
            $rol = RolesUsuariosAdicionales::on($db_country)->select('IDRol')->where('IDUsuarioAdicional', $user_id)->pluck('IDRol');
            $rol = json_decode($rol, true);
        }

        if ($is_additional && $user_type != "A") 
        {
            if (empty($rol) || !in_array(SELF::ROL_CUSTOMERS_SALES, $rol) || !in_array(SELF::ROL_REPORTS, $rol)) 
            {
                return ["Error"];
            }
        }

        if ($is_additional) 
        {
            $user_id  = UsuariosAdicionales::on($db_country)
                            ->select('IDUsuario')
                            ->where('IDUsuarioAdicional', $user_id)
                            ->first()->IDUsuario;

            $moneda = Monedas::on($db_country)->where('IDUsuario', $user_id)->where('PorDefecto', 1)->first();
        } else {
            $moneda = Monedas::on($db_country)->where('IDUsuario', $user_id)->where('PorDefecto', 1)->first();
        }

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

    public function salesVsBuys(int $user_id, string $user_type, bool $is_additional, string $db_country)
    {
        if ($is_additional && $user_type === "B") {
            $rol = RolesUsuariosAdicionales::on($db_country)->select('IDRol')
                    ->where('IDUsuarioAdicional', $user_id)
                    ->pluck('IDRol');
            $rol = json_decode($rol, true);
        }

        if ($is_additional && $user_type != "A") 
        {
            if (empty($rol) || !in_array(SELF::ROL_CUSTOMERS_SALES, $rol) || !in_array(SELF::ROL_PROVIDERS_SALES, $rol) || !in_array(SELF::ROL_REPORTS, $rol)) 
            {
                return ["Error"];
            }
        }

        if ($is_additional) 
        {
            $user_id  = UsuariosAdicionales::on($db_country)
                            ->select('IDUsuario')
                            ->where('IDUsuarioAdicional', $user_id)
                            ->first()->IDUsuario;

            $moneda = Monedas::on($db_country)->where('IDUsuario', $user_id)->where('PorDefecto', 1)->first();
        } else {
            $moneda = Monedas::on($db_country)->where('IDUsuario', $user_id)->where('PorDefecto', 1)->first();
        }

        $currencySymbol = MonedaBaseRepository::getSymbol($db_country, $moneda->IDMonedaBase);

        $comprobantesRepository = new ComprobantesRepositorySql($user_id, $db_country);
        $comprasRepository      = new ComprasRepository($user_id,$db_country);

        $salesIncome = $comprobantesRepository->salesVsBuys($moneda->IDMoneda);
        $buysExpense = $comprasRepository->salesVsBuys($moneda->IDMoneda);


        return
        [
            (object)[
                'name' => "Ventas",
                'data' => $comprobantesRepository->sixPreviusMonth($salesIncome)
            ],
            (object)[
                'name' => "Compras",
                'data' => $comprobantesRepository->sixPreviusMonth($buysExpense)
            ],
            (object)[
                'lastUpdate' => NULL,
                'Currency' => $currencySymbol
            ]
        ];

    }

    public function AnnualSales(int $user_id, string $user_type, bool $is_additional, string $db_country)
    {
        if ($is_additional && $user_type === "B") {
            $rol = RolesUsuariosAdicionales::on($db_country)->select('IDRol')->where('IDUsuarioAdicional', $user_id)->pluck('IDRol');
            $rol = json_decode($rol, true);
        }

        if ($is_additional && $user_type != "A") 
        {
            if (empty($rol) || !in_array(SELF::ROL_CUSTOMERS_SALES, $rol)) 
            {
                return ["Error"];
            }
        }

        if ($is_additional) 
        {
            $user_id  = UsuariosAdicionales::on($db_country)
                            ->select('IDUsuario')
                            ->where('IDUsuarioAdicional', $user_id)
                            ->first()->IDUsuario;

            $moneda = Monedas::on($db_country)->where('IDUsuario', $user_id)->where('PorDefecto', 1)->first();

        } else {
            $moneda = Monedas::on($db_country)->where('IDUsuario', $user_id)->where('PorDefecto', 1)->first();
        }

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
            if ($sbv->TipoMovimiento == 'Egreso') {
                if($idMonedaCaja != $idMonedaDef)
                    $sbv->Importe = ($sbv->Importe * (-1)) / $sbv->TipoDeCambio;
                else
                    $sbv->Importe = $sbv->Importe * (-1);
            }
            if ($sbv->TipoMovimiento == 'Ingreso' && $sbv->IDMonedaMovimiento != $idMonedaCaja) $sbv->Importe = $this->getTotalChange($sbv->Importe, $sbv->TipoDeCambio, $idMonedaCaja, $sbv->IDMonedaMovimiento, $idMonedaDef); 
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
        return CajaView::on($db_country)->where('IDUsuario', $user_id)->where('IDCajas', $id_saving_bank)->get();
    }

}
