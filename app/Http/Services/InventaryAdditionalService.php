<?php
namespace App\Http\Services;

use App\Contracts\Inventory;
use App\Repositories\Mssql\InventariosAdditionalRepository;
use App\Traits\ConceptTrait;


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

    public function getReserveInventoryId(int $userId, ?int $integrationId = null, bool $isFullFilment = false): ?int
    {
        return null;
    }
}