<?php

namespace App\Http\Services;

use App\Repositories\Mssql\ComprasRepository;
use App\Repositories\Mssql\CajasRepository;
use App\Repositories\Mssql\ConfiguracionUsuarioRepository;
use App\Repositories\Mssql\PlanesPagosRepository;
use App\Repositories\Mongo\ComprobantesRepository;
use App\Models\CajaView;
use App\Models\Monedas;
use App\Models\Usuario;
use App\Models\UsuarioView;
use App\Models\PlanesPagos;
use App\Repositories\Mssql\AlertasGeneradasRepository;

class DashboardService
{
    public function getPendingBills(int $user_id, string $db_country)
    {   
        $compras_repository = new ComprasRepository($user_id, $db_country);
        $results = $compras_repository->getPendingBillsBuilder();

        $pendingBills = new \stdClass();
        $pendingBills->Items = array();
        $pendingBills->TotalItems = $results->count();

        foreach ($results->orderBy('Fecha','DESC')->take(5)->get() as $factura) {
            $data = new \stdClass();
            $data->ID = $factura->IDCompra;
            $data->Fecha = date("d/m/Y", strtotime($factura->Fecha));
            $data->RazonSocial = strtoupper($factura->persona->NombreFantansia == "" ? $factura->persona->RazonSocial : $factura->persona->NombreFantansia);
            $data->Numero = "{$factura->Tipo} {$factura->NroFactura}";
            $data->ImporteTotalNeto = strval(number_format($factura->Saldo, 2, ",", "."));
            array_push($pendingBills->Items, $data);
        }

        return $pendingBills;
    }

    public function getPendingPayment(int $user_id, string $db_country)
    {   
        $collection_name = 'usuario.id.' . $user_id;
        $comprobantes_repository = new ComprobantesRepository($user_id, $db_country);
        $results = $comprobantes_repository->getPendingPayment($collection_name);
        return $results;
    }

    public function getSavingBanks(int $user_id, string $db_country)
    {   
        $cajas_repository = new CajasRepository($user_id, $db_country);
        $results = $cajas_repository->getActiveSavingBanks();
        $savingBanks = array();

        foreach ($results as $savingBank) {
            $data = new \stdClass();
            $data->ID = $savingBank->IDCaja;
            $data->Nombre = $savingBank->Nombre;
            $data->CodigoMoneda = $savingBank->moneda->monedabase->CodigoMoneda;
            $data->Total = $this->getTotalFromSavingBank($user_id, $savingBank->IDCaja, $savingBank->moneda->IDMoneda, $db_country);
            array_push($savingBanks, $data);
        }

        return $savingBanks;
    }

    public function getChangeType(int $user_id, string $db_country) {
        $configuracionusuario_repository = new ConfiguracionUsuarioRepository($user_id, $db_country);
        $changeType = $configuracionusuario_repository->getChangeType($user_id, $db_country);
        if ($changeType != null)
            return $changeType->Valor;
        else
            return "1";
    }

    public function getNotifications(int $user_id, string $db_country) {
        $alertasgeneradas_repository = new AlertasGeneradasRepository($user_id, $db_country);
        $results = $alertasgeneradas_repository->getGeneratedAlerts($user_id, $db_country);
        $response = new \stdClass();
        $response->generatedAlerts = array();

        foreach ($results as $alert) {
            $data = new \stdClass();
            $data->Tipo = $alert->alerta->AvisoAlerta == "El pago a un proveedor es" ? "1" : "0";
            $data->ID = ($data->Tipo == "1") ? $alert->IDPagos : $alert->IDCobranzas;
            $data->Mensaje = $alert->NroComprobante . (($data->Tipo == "1") ? " Al Proveedor: " : " Al Cliente: ") . $alert->persona->RazonSocial;
            array_push($response->generatedAlerts, $data);
        }
        
        if (!$this->getUsesAutomaticDebit($user_id, $db_country)) {
            $plan = $this->GetCurrentPlan($user_id, $db_country);
            if ($plan != null) {
                
                $planes = PlanesPagos::on($db_country)->where([
                    ['IDUsuario', '=', $plan->IDUsuario],
                    ['FechaInicioPlan', '<=', $plan->FechaFinPlan]
                ])->count();

                if ($planes > 0) {
                    $diferencia = (int)((strtotime($plan->FechaFinPlan) - time()) / (60 * 60 * 24));
                    if ($diferencia <= 5) {
                        $planAlert = new \stdClass();
                        $planAlert->nombre = $plan->plan->Nombre;
                        $planAlert->cant = $diferencia;
                        $response->planAlert = $planAlert;
                    }
                }
            }                
        }

        return $response;
    }
    
    public function getTotalFromSavingBank(int $user_id, int $id_saving_bank, int $id_coin, string $db_country) {
        $idMonedaCaja = $id_coin;
        $idMonedaDef = Monedas::on($db_country)->where('IDUsuario', $user_id)->where('PorDefecto', 1)->first()->IDMoneda;
        $savingBankView = $this->getSavingBankView($user_id, $id_saving_bank, $db_country);
        
        foreach ($savingBankView as $sbv) {
            if ($sbv->TipoMovimiento == 'Egreso') $sbv->Importe = $sbv->Importe * (-1);
            if ($sbv->TipoDeCambio == 0) $sbv->TipoDeCambio = 1; 
            if ($sbv->TipoMovimiento == 'Ingreso' && $sbv->IDMonedaMovimiento != $idMonedaCaja) $sbv->Importe = $this->getTotalChange($sbv->Importe, $sbv->TipoDeCambio, $idMonedaCaja, $sbv->IDMonedaMovimiento, $idMonedaDef); 
        }
        
        return $savingBankView->sum('Importe');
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

    public function getUsesAutomaticDebit(int $user_id, string $db_country)
    {        
        return Usuario::on($db_country)->where('IDUsuario', $user_id)->first()->TieneDebitoAutomatico;
    }

    public function getSavingBankView(int $user_id, int $id_saving_bank, string $db_country)
    {
        return CajaView::on($db_country)->where('IDUsuario', $user_id)->where('IDCajas', $id_saving_bank)->get();
    }

    public function GetCurrentPlan(int $user_id, string $db_country) {
        $pagosplanes_repository = new PlanesPagosRepository($user_id, $db_country);
        $user = UsuarioView::on($db_country)->where('IDUsuario', $user_id)->first();
        $company = Usuario::on($db_country)->where([
            ['IDUsuarioPadre', '!=', null],
            ['IDUsuario', '=', $user_id]
        ])->first();

        return $pagosplanes_repository->getCurrentPlan($user, $company);
    }
}
