<?php

namespace App\Http\Services;

use App\Models\Banco;
use App\Models\PuntosDeVenta;
use App\Repositories\Mssql\PuntosDeVentaRepository;
use Illuminate\Support\Facades\DB;

class PuntoDeVentaService extends Service
{

    private $user_id;
    private $country_db;
    private PuntosDeVentaRepository $punto_repository;
    
    public function __construct($country_db, $user_id)
    {
        $this->country_db = $country_db;
        $this->user_id = $user_id;
        $this->punto_repository = new PuntosDeVentaRepository($user_id, $country_db);
    }

    public function createFromRegister($punto)
    {
        if(!$this->punto_repository->getPunto($punto)) 
        {
            $this->punto_repository->createFromRegister($punto);
        }
    }

    public function getSalePoints($queryParams = [])
    {
        $this->defaultLimit($queryParams['limit'] ?? null);
        $query = $this->punto_repository->getSalePoints();

        if ($queryParams['paginate'] ?? null){
            return $query->paginate($this->limit);
        }

        return $query->limit($this->limit)->get();
    }
    
}
