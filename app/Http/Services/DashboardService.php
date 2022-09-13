<?php

namespace App\Http\Services;

use App\Repositories\Mssql\ComprasRepository;
use App\Repositories\Mssql\CajasRepository;
use App\Repositories\Mongo\ComprobantesRepository;
use App\Models\CajaView;
use App\Models\Monedas;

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
        $results = strval(number_format($comprobantes_repository->getPendingPayment($collection_name), 2, ",", "."));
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
    
    public function getTotalFromSavingBank(int $user_id, int $id_saving_bank, int $id_coin, string $db_country) {
        $idMonedaCaja = $id_coin;
        $idMonedaDef = Monedas::on($db_country)->where('IDUsuario', $user_id)->where('IDMoneda', $id_coin)->where('PorDefecto', 1)->first();
        $savingBankView = $this->getSavingBankView($user_id, $id_saving_bank, $db_country);
        
        foreach ($savingBankView as $sbv) {
            if ($sbv->TipoMovimiento == 'Egreso') $sbv->Importe = $sbv->Importe * (-1);
            if ($sbv->TipoDeCambio == 0) $sbv->TipoDeCambio = 1; 
            if ($sbv->TipoMovimiento == 'Ingreso' && $sbv->IDMonedaMovimiento != $idMonedaCaja) $sbv->Importe = $this->getTotalChange($sbv->Importe, $sbv->TipoDeCambio, $idMonedaCaja, $sbv->IDMonedaMovimiento, $idMonedaDef); 
        }
        
        return $savingBankView->sum('Importe');
    }

    public function getTotalChange($mount, $change_tipe, $id_saving_bank_coin, $id_movement_coin, $id_default_coin) {
        if ($id_saving_bank_coin == $id_movement_coin){
            return $mount;
        }
        else {
            if ($id_movement_coin == $id_default_coin) return $mount / $change_tipe;
            else return $mount * $change_tipe;
        }
    }

    public function getSavingBankView(int $user_id, int $id_saving_bank, string $db_country)
    {
        return CajaView::on($db_country)->where('IDUsuario', $user_id)->where('IDCajas', $id_saving_bank)->get();
    }
}
