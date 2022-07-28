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

    public function create()
    {
    }

    public function createInitial($moneda_id)
    {
        $now = date('Y-m-d H:i:s');
        $tipos = ['default' => 78, 'mercadopago' => 80];

        foreach($tipos as $tipo => $tipo_id){
            Bancos::on($this->country)->create([
                'IDUsuario' => $this->user_id,
                'NroCuenta' => '',
                'Activo' => 1,
                'FechaAlta' => $now,
                'SaldoInicial' => 0,
                'IDBancoBase' => $tipo_id, //default
                'Ejecutivo' => null,
                'Direccion' => null,
                'Telefono' => null,
                'Email' => null,
                'Observaciones' => null,
                'Tipo' => "B",
                'TipoTarjeta' => null,
                'IDMoneda' => $moneda_id,
                'SaldoActual' => 0,
            ]);
        }

    }

}