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
        $lastInventory = $this->repository->getLastInventoryBilled($queryParams);

        if ($queryParams['paginate'] ?? null && filter_var($queryParams['paginate'], FILTER_VALIDATE_BOOLEAN)){
            $result = $query->paginate($this->limit);
        }else{
            $result = $query->limit($this->limit)->get();
        }

        if ($lastInventory) {
            $lastBilled = $result->firstWhere('IDInventario', $lastInventory->IDInventario);
            if ($lastBilled) {
                $lastBilled->isLastBilled = "1";
            } else {
                $result->first()->isLastBilled = "1";
            }
        } else {
            $default = $result->firstWhere('PorDefectoReservas', true);
            if ($default) {
                $default->isLastBilled = "1";
            } else {
                $result->first()->isLastBilled = "1";
            }
        }

        return $result;
    }

    public function getReserveInventoryId(int $userId, ?int $integrationId = null, bool $isFullFilment = false): ?int
    {
        return null;
    }
}