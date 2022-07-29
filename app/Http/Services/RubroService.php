<?php

namespace App\Http\Services;
use App\Repositories\Mssql\RubroRepository;

class RubroService
{

    private string $db_country;
    private $user_id;
    
    public function __construct(string $db_country, $user_id)
    {
        $this->db_country = $db_country;
        $this->user_id = $user_id;
    }


    public function createInitial()
    {   
        $rubro_repository = new RubroRepository($this->db_country, $this->user_id);
        return $rubro_repository->createInitial();
    }


}
