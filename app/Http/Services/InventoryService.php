<?php
namespace App\Http\Services;

use App\Contracts\Inventory;
use App\Repositories\Mssql\ConfigurationIntegrationRepository;
use App\Repositories\Mssql\InventariosRepository;
use App\Traits\ConceptTrait;


class InventoryService extends Service implements Inventory
{

    use ConceptTrait;

    public function __construct(
        public InventariosRepository $repository,
        ){}

    public function getInventaries($queryParams){
        $query = $this->repository->getInventoriesByUser($queryParams);
        
        if ($queryParams['paginate'] ?? null &&  filter_var($queryParams['paginate'], FILTER_VALIDATE_BOOLEAN))
            return $query->paginate($this->limit);

        return $query->limit($this->limit)->get();
    }

    public function getReserveInventoryId(
        int $userId,
        ?int $integrationId = null,
        bool $isFullFilment = false
    ): ?int
    {
        $defaultInventory = $this->repository->getInventoryByUserAndDefault($userId);

        if (empty($integrationId)) {
            return $defaultInventory;
        }

        $inventoryIntegration = (ConfigurationIntegrationRepository::class)->getInventoryIntegration($integrationId, $isFullFilment);

        if (empty($inventoryIntegration)) {
            return $defaultInventory;
        }

        $inventory = $this->repository->getInventoryByUserAndDefault($inventoryIntegration);

        if (!$inventory) {
            $inventory = $this->repository->getInventoryByUserAndDefault($userId);
        }

        if (!$inventory) {
            $inventory = $this->repository->getInventoryByUser($userId, true);
        }

        if (!$inventory) {
            $inventory = $this->repository->getInventoryByUser($userId);
        }

        return $inventory?->IDInventario;
    }
}