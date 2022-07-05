<?php

namespace App\Repositories\Mssql;

use Illuminate\Support\Facades\DB;
use App\Models\Cajas;

class CajasRepository
{   
    private int $user_id;
    private string $country;

    public function __construct(int $user_id, $country)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function create(int $id_moneda) : Cajas
    {
        return Cajas::on($this->country)->create([
            'IDUsuario' => $this->user_id,
            'Nombre' => 'Caja en pesos',
            'IDMoneda' => $id_moneda
        ]);
        
    }

}