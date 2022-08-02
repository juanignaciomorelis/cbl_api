<?php

namespace App\Repositories\Mssql;

use Illuminate\Support\Facades\DB;
use App\Models\CondicionesVenta;


class CondicionesVentaRepository
{   
    private int $user_id;
    private string $country;

    public function __construct(int $user_id, $country)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function createInitial(int $caja_id): void
    {

        $condiciones = [
            'Efectivo' => [
                'CobranzaAutomatica' => true,
                'PorDefecto' => 1,
                'IDCaja' => $caja_id,
                'Activa' => 1
            ],
            'Cheque' => [
                'CobranzaAutomatica' => false,
                'PorDefecto' => 0,
                'IDCaja' => null,
                'Activa' => 1,
            ],
            'Cuenta corriente' => [
                'CobranzaAutomatica' => false,
                'PorDefecto' => 0,
                'IDCaja' => null,
                'Activa' => 1,
            ],
            'MercadoPago' => [
                'CobranzaAutomatica' => false,
                'PorDefecto' => 0,
                'IDCaja' => null,
                'Activa' => 1, 
            ],
            'Tarjeta de debito' => [
                'CobranzaAutomatica' => false,
                'PorDefecto' => 0,
                'IDCaja' => null,
                'Activa' => 1, 
            ],
            'Tarjeta de credito' => [
                'CobranzaAutomatica' => false,
                'PorDefecto' => 0,
                'IDCaja' => null,
                'Activa' => 1, 
            ],
            'Ticket' => [
                'CobranzaAutomatica' => false,
                'PorDefecto' => 0,
                'IDCaja' => null,
                'Activa' => 1, 
            ],
            'PayU' => [
                'CobranzaAutomatica' => false,
                'PorDefecto' => 0,
                'IDCaja' => null,
                'Activa' => 1, 
            ]
        ];

        foreach($condiciones as $condicion => $parametros) {
            CondicionesVenta::on($this->country)->create([
                'IDUsuario'     => $this->user_id,
                'Activa'        => $parametros['Activa'],
                'FechaAlta'     => date('Y-m-d H:i:s'),
                'Nombre'        => $condicion,
                'CobranzaAutomatica' => $parametros['CobranzaAutomatica'],
                'IDCaja' => $parametros['IDCaja'],
                'PorDefecto' => $parametros['PorDefecto']

            ]);
        }
    }

}