<?php

namespace App\Http\Services;

use App\Repositories\Mssql\ComprasRepository;
use App\Repositories\Mssql\CajasRepository;
use App\Repositories\Mssql\ConfiguracionUsuarioRepository;
use App\Repositories\Mssql\PlanesPagosRepository;
use App\Repositories\Mongo\ComprobantesRepository;
use App\Models\CajaView;
use App\Models\Monedas;
use App\Models\PermisosUsuariosAdicionales;
use App\Models\Usuario;
use App\Models\UsuarioView;
use App\Models\PlanesPagos;
use App\Models\Roles;
use App\Models\Permisos;
use App\Models\FormulariosRoles;
use App\Models\RolesUsuariosAdicionales;
use App\Models\RolesPersonalizadosUsuariosAdicionales;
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
        $pagosplanes_repository = new PlanesPagosRepository($user_id, $db_country);
        $alertasgeneradas_repository = new AlertasGeneradasRepository($user_id, $db_country);
        $results = $alertasgeneradas_repository->getGeneratedAlerts($user_id, $db_country);
        $response = new \stdClass();
        $response->generatedAlerts = array();
        $response->planAlert = new \stdClass();

        foreach ($results as $alert) {
            $data = new \stdClass();
            $data->Tipo = $alert->alerta->AvisoAlerta == "El pago a un proveedor es" ? "1" : "0";
            $data->ID = ($data->Tipo == "1") ? $alert->IDPagos : $alert->IDCobranzas;
            $data->Mensaje = $alert->NroComprobante . (($data->Tipo == "1") ? " Al Proveedor: " : " Al Cliente: ") . $alert->persona->RazonSocial;
            array_push($response->generatedAlerts, $data);
        }
        
        if (!$this->getUsesAutomaticDebit($user_id, $db_country)) {
            $plan = $pagosplanes_repository->getCurrentPlan();
            if ($plan != null) {
                
                $planes = PlanesPagos::on($db_country)->where([
                    ['IDUsuario', '=', $plan->IDUsuario],
                    ['FechaInicioPlan', '<=', $plan->FechaFinPlan]
                ])->count();

                if ($planes > 0) {
                    $diferencia = (int)((strtotime($plan->FechaFinPlan) - time()) / (60 * 60 * 24));
                    if ($diferencia <= 5) {
                        $response->planAlert->Plan = $plan->plan->Nombre;
                        $response->planAlert->Mensaje = $diferencia == 1 ? "Su plan vence en " . $diferencia . " día." : "Su plan vence en " . $diferencia . " días.";
                    }
                }
            }                
        }

        return $response;
    }

    public function getPermissions(int $user_id, $is_additional, string $db_country) {

        if ($is_additional)
            $user = UsuarioView::on($db_country)->where('IDUsuarioAdicional', $user_id)->first();
        else
            $user = UsuarioView::on($db_country)->where('IDUsuario', $user_id)->first();

        $permissions = new \stdClass();

        switch ($user->Tipo) {
            case "A":
                $permissions->tipo = "A";
                $permissions->lista_roles = Roles::on($db_country)->select('IDRol')->pluck('IDRol');
                $permissions->lista_permisos = Permisos::on($db_country)->select('IDPermiso')->pluck('IDPermiso');
                $permissions->lista_roles_personalizados = FormulariosRoles::on($db_country)->orderBy('IDRol', 'ASC')->get()->groupBy('IDRol')->map(fn($IDRol) => $IDRol->pluck('IDFormulario'))->sortByDesc('IDFormulario');   
                break;
            case "B":
                $permissions->tipo = "B";
                $permissions->lista_roles = RolesUsuariosAdicionales::on($db_country)->select('IDRol')->where('IDUsuarioAdicional', $user_id)->pluck('IDRol');
                $permissions->lista_permisos = PermisosUsuariosAdicionales::on($db_country)->select('IDPermiso')->where('IDUsuarioAdicional', $user_id)->pluck('IDPermiso');
                $permissions->lista_roles_personalizados = FormulariosRoles::on($db_country)->whereIn('IDRol', $permissions->lista_roles)->get()->groupBy('IDRol')->map(fn($IDRol) => $IDRol->pluck('IDFormulario'))->sortByDesc('IDFormulario');
                break;
            case "C":
                $permissions->tipo = "C";
                $permissions->lista_roles = array_map('intval', json_decode(RolesPersonalizadosUsuariosAdicionales::on($db_country)->select('IDRol')->where('IDUsuarioAdicional', $user_id)->groupBy('IDRol')->pluck('IDRol')));
                $permissions->lista_permisos = PermisosUsuariosAdicionales::on($db_country)->select('IDPermiso')->where('IDUsuarioAdicional', $user_id)->pluck('IDPermiso');
                $permissions->lista_roles_personalizados = RolesPersonalizadosUsuariosAdicionales::on($db_country)->orderBy('IDRol', 'ASC')->where('IDUsuarioAdicional', $user_id)->get()->groupBy('IDRol')->map(fn($IDRol) => $IDRol->pluck('IDFormulario'))->sortByDesc('IDFormulario');
                break;
            case "T":
                $permissions->tipo = "T";
                $permissions->lista_roles = [];
                $permissions->lista_permisos = [];
                $permissions->lista_roles_personalizados = [];
                break;
        }

        return $permissions;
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
}
