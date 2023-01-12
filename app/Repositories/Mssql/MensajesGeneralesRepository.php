<?php

namespace App\Repositories\Mssql;

use App\Models\MensajesGenerales;
use Illuminate\Support\Facades\DB;


class MensajesGeneralesRepository
{   
    private string $country;

    public function __construct(string $country)
    {
        $this->country = $country;
    }

    public function menssage()
    {
        $date = date('Y-m-d H:i:s');

        return MensajesGenerales::on($this->country)
            ->select('Texto', 'Prioridad')
			->where([
				['Activo', '=', 1],
				['FechaFin', '>', $date]
			])
			->orWhere([
				['Activo', '=', 1,],
				['FechaFin', '=', null]
			])
            ->orderBy('Prioridad', "DESC")
            ->orderBy('FechaAlta', "DESC")
			->get('Prioridad','Texto');
	
    }
}
