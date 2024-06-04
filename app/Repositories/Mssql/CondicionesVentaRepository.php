<?php

namespace App\Repositories\Mssql;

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

        $currentAccountName = $this->country == 'cl' ? 'Crédito' :  'Cuenta corriente';

        $condiciones = [
            'Efectivo' => [
                'CobranzaAutomatica' => true,
                'PorDefecto' => 1,
                'IDCaja' => $caja_id,
                'Activa' => 1,
                'FormaDePago' => 'Efectivo'
            ],
            'Cheque' => [
                'CobranzaAutomatica' => false,
                'PorDefecto' => 0,
                'IDCaja' => null,
                'Activa' => 1,
                'FormaDePago' => null
            ],
            $currentAccountName => [
                'CobranzaAutomatica' => false,
                'PorDefecto' => 0,
                'IDCaja' => null,
                'Activa' => 1,
                'FormaDePago' => null
            ],
            'MercadoPago' => [
                'CobranzaAutomatica' => false,
                'PorDefecto' => 0,
                'IDCaja' => null,
                'Activa' => 1,
                'FormaDePago' => 'Transferencia'
            ],
            'Tarjeta de debito' => [
                'CobranzaAutomatica' => false,
                'PorDefecto' => 0,
                'IDCaja' => null,
                'Activa' => 1, 
                'FormaDePago' => null
            ],
            'Tarjeta de credito' => [
                'CobranzaAutomatica' => false,
                'PorDefecto' => 0,
                'IDCaja' => null,
                'Activa' => 1, 
                'FormaDePago' => null
            ],
            'Ticket' => [
                'CobranzaAutomatica' => false,
                'PorDefecto' => 0,
                'IDCaja' => null,
                'Activa' => 1, 
                'FormaDePago' => null
            ],
            'PayU' => [
                'CobranzaAutomatica' => false,
                'PorDefecto' => 0,
                'IDCaja' => null,
                'Activa' => 1, 
                'FormaDePago' => null
            ],
            'PagoNube' => [
                'CobranzaAutomatica' => false,
                'PorDefecto' => 0,
                'IDCaja' => null,
                'Activa' => 1, 
                'FormaDePago' => 'Transferencia'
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
                'PorDefecto' => $parametros['PorDefecto'],
                'FormaDePago' => $parametros['FormaDePago']
            ]);
        }
    }

}