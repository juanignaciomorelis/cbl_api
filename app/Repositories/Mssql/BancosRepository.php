<?php

namespace App\Repositories\Mssql;

use Illuminate\Support\Facades\DB;
use App\Models\Bancos;

class BancosRepository
{   
    private int $user_id;
    private string $country;

    public function __construct(int $user_id, $country)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function create(int $moneda_id, string $tipo) : Bancos
    {
        $now = date('Y-m-d H:i:s');

        $tipo_id = $tipo == 'default' ? 78 : 80; //80 = mercadopago

        return Bancos::on($this->country)->create([
            'IDUsuario' => $this->user_id,
            'NroCuenta' => "",
            'Activo' => 1,
            'FechaAlta' => $now,
            'SaldoInicial' => 0,
            'IDBancoBase' => $tipo_id, //default
            'Ejecutivo' => '',
            'Direccion' => '',
            'Telefono' => '',
            'Email' => '',
            'Observaciones' => '',
            'Tipo' => "B",
            'TipoTarjeta' => '',
            'IDMoneda' => $moneda_id,
            'SaldoActual' => 0,
        ]);
        
    }

}