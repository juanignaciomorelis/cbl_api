<?php
namespace App\Http\Services;

use App\Contracts\Person;
use App\Repositories\Mssql\PersonaRepository;

class ProviderService extends Service implements Person{

    public function __construct(
        public PersonaRepository $personRepo
    ){}

    public function get($queryParams){
        $query = $this->personRepo->getProviders($queryParams);
        
        if($queryParams['paginate'] ?? null &&  filter_var($queryParams['paginate'], FILTER_VALIDATE_BOOLEAN))
            return $query->paginate($queryParams['limit']??15);

            return $query->get();
    }

    public function show($id){
        return $this->personRepo->getById($id)->provider()->get();
    }
}