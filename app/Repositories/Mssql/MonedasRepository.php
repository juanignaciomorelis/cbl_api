<?php

namespace App\Repositories\Mssql;

use App\Models\Monedas;
use App\Repositories\Mssql\MonedaBaseRepository;

class MonedasRepository
{   
    private int $user_id;
    private string $country;

    public function __construct(int $user_id, $country)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function createInitial() : Monedas
    {
        $now = date('Y-m-d H:i:s');

        $monedabase = MonedaBaseRepository::getCurrencyByCountry($this->country);
        
        return Monedas::on($this->country)->create([
            'IDUsuario' => $this->user_id,
            'PorDefecto' => 1,
            'IDMonedaBase' => $monedabase->IDMonedaBase,
            'Activa' => 1,
            'FechaAlta' => $now
        ]);
        
    }

    public function getDefaultCurrency()
    {
        return Monedas::on($this->country)->where([
            'IDUsuario' => $this->user_id,
            'PorDefecto' => 1,
            'Activa' => 1
        ])->first();
    }


    public function getSecondaryCurrency()
    {
        return Monedas::on($this->country)->where([
            'IDUsuario' => $this->user_id,
            'PorDefecto' => 0,
            'Activa' => 1
        ])->first();
    }

    public function hasMultiCurrency() : bool
    {
        $result = Monedas::on($this->country)->where([
            'IDUsuario' => $this->user_id,
            'Activa' => 1
        ])->get();

        return ($result->count() > 1);
    }
}