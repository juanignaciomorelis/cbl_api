<?php

namespace App\Repositories\Mssql;

use App\Models\Persona;

class PersonaRepository
{   
    private $user_id;
    private $country;

    public function __construct($country = null, $user_id = null)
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
        return Persona::on($this->country)->where('CUIT', $cuit)->first();
    }
    
    public function getProviders($queryParams){
        $query = $this->getAll($queryParams);
        $query->provider();
        return $query;
    }

    public function getClients($queryParams){
        $query = $this->getAll($queryParams);
        $query->client();
        return $query;
    }

    public function getAll($queryParams){
        $query = Persona::user();
        $query->configQuery($queryParams);
        if($queryParams['id'] ?? null) $query->where('IDPersona', $queryParams['id']);
        if($queryParams['search'] ?? null)
            $query->search($queryParams['search']);
        return $query;
    }

    public function getById($id){
        return Persona::user()->person($id);
    }
    
    public function getByCode($code) {
        return Persona::where('Codigo', $code)->first();
    }
}