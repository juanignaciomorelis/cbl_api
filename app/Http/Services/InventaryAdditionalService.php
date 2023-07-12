<?php
namespace App\Http\Services;

use App\Contracts\Inventory;
use App\Traits\ConceptTrait;
use App\Http\Services\Service;
use App\Repositories\Mssql\InventariosAdditionalRepository;


class InventaryAdditionalService extends Service implements Inventory{

    use ConceptTrait;

    public function __construct(
        public InventariosAdditionalRepository $repository,
        ){}

    public function getInventaries($queryParams){
        $query = $this->repository->getInventoriesByUser($queryParams);
        
        if ($queryParams['paginate'] ?? null &&  filter_var($queryParams['paginate'], FILTER_VALIDATE_BOOLEAN))
            return $query->paginate($this->limit);

        return $query->limit($this->limit)->get();
    }
    
}