<?php
namespace App\Http\Services;

use App\Repositories\Mssql\ConceptsRepository;

class ConceptService{

    public function __construct(public ConceptsRepository $repository){}

    public function getConcepts($queryParams){
        return $this->repository->getConcepts($queryParams)->get();
    }
    
    public function deleteConcepts($queryParams){
        return $this->repository->deleteConcepts($queryParams);
    }
}