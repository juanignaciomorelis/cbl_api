<?php
namespace App\Http\Services;

use App\Repositories\Mssql\ConceptsRepository;

class ConceptService{

    public function __construct(public ConceptsRepository $repository){}

    public function getConcepts($queryParams){
        $query = $this->repository->getConcepts($queryParams);

        if($queryParams['paginate'] ?? null &&  filter_var($queryParams['paginate'], FILTER_VALIDATE_BOOLEAN))
            return $query->paginate($queryParams['limit']??15);

        return $query->get();
    }
    
    public function deleteConcepts($queryParams){
        return $this->repository->deleteConcepts($queryParams);
    }
}