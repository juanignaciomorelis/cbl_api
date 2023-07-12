<?php
namespace App\Http\Services;

use App\Contracts\Person;
use App\Repositories\Mssql\PersonaRepository;

class ClientService extends Service implements Person{

    public function __construct(
        public PersonaRepository $personRepo
    ){}

    public function get($queryParams){
        $query = $this->personRepo->getClients($queryParams);

        if ($queryParams['paginate'] ?? null &&  filter_var($queryParams['paginate'], FILTER_VALIDATE_BOOLEAN))
            return $query->paginate($this->limit);

        return $query->limit($this->limit)->get();
    }
}