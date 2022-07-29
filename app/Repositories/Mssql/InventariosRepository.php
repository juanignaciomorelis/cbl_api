<?php

namespace App\Repositories\Mssql;

use App\Models\Inventario;

class InventariosRepository
{   
    private int $user_id;
    private int $puntoventa_id;
    private string $country;

    public function __construct(int $user_id, int $puntoventa_id, $country)
    {
        $this->user_id = $user_id;
        $this->puntoventa_id = $puntoventa_id;
        $this->country = $country;
    }

    public function create(int $provincia_id, int $ciudad_id, string $telefono) : Inventario
    {
        $now = date('Y-m-d H:i:s');

        return Inventario::on($this->country)->create([
            'IDUsuario' => $this->user_id,
            'IDPuntoVenta' => $this->puntoventa_id,
            'FechaAlta'    => $now,
            'Nombre'  => 'Principal',
            'IDProvincia' => $provincia_id,
            'IDCiudad' => $ciudad_id,
            'Direccion' => '',
            'Telefono'  => $telefono,
            'FechaUltimoInventarioFisico' => $now,
            'Activo' => 1,
            'PorDefectoReservas' => 1
        ]);
        
    }

}