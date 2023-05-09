<?php
namespace App\Http\Services;

use App\Providers\Addons\Facades\JWTAuth;

class PriceHistoricalService extends Service{

    public static function setPriceHistorical($payload){
        return [
            "IDConcepto" => $payload->IDConcepto,
            "IDUsuario" => $payload->IDUsuario,
            "Fecha" => date("Y-m-d H:i:s"),
            "CostoInterno" => $payload->CostoInterno,
            "PrecioUnitario" => $payload->PrecioFinal,
            "Rentabilidad" => $payload->Rentabilidad,
            "UsuarioAlta" => JWTAuth::user()->Email,
        ];
    }


}