<?php

namespace App\Repositories\Mssql;

use Illuminate\Support\Facades\DB;
use App\Models\Monedas;

class MonedasRepository
{   
    private int $user_id;
    private string $country;

    public function __construct(int $user_id, $country)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function create() : Monedas
    {
        $now = date('Y-m-d H:i:s');

        return Monedas::on($this->country)->create([
            'IDUsuario' => $this->user_id,
            'PorDefecto' => 1,
            'IDMonedaBase' => 1,
            'Activa' => 1,
            'FechaAlta' => $now
        ]);
        
    }

}