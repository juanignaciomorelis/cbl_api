<?php

namespace App\Repositories\Mssql;

use App\Models\Persona;

class PersonaRepository
{   
    private $user_id;
    private $country;

    public function __construct($country, $user_id)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function create(array $persona) : Persona
    {
        return Persona::on($this->country)->create($persona);
    }

    public function getByCuit(string $cuit)
    {
        return Persona::on($this->crountry)->where('CUIT', $cuit)->first();
    }
    

}