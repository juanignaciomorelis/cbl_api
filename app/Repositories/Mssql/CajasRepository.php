<?php

namespace App\Repositories\Mssql;

use App\Models\Caja;
use Carbon\Carbon;

class CajasRepository
{   
    private ?int $user_id;
    private ?string $country;

    public function __construct(int $user_id = null, $country = null)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function create(int $id_moneda) : Caja
    {
        return Caja::on($this->country)->create([
            'IDUsuario' => $this->user_id,
            'Nombre' => 'Caja en pesos',
            'IDMoneda' => $id_moneda
        ]);
    }

    public function getActiveSavingBanks() {
        return Caja::on($this->country)->with('moneda.monedabase')->where([
            ['IDUsuario', '=', $this->user_id], 
            ['FechaBaja', '=', null]])->orderBy('Nombre','ASC')->get();
    }

    public static function validateArcheoDate(Carbon $date, int $cashRegisterId): bool
    {
        $box = Caja::find($cashRegisterId);

        if (empty($box) || empty($box->FechaArqueo)) {
            return false;
        }

        return $date->lt($box->FechaArqueo);
    }
}