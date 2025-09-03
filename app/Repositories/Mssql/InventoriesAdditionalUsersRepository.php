<?php

namespace App\Repositories\Mssql;

use App\Models\InventarioAdicionales;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Database\Eloquent\Builder;

class InventoriesAdditionalUsersRepository
{
    private string $country;

    public function __construct(string $country)
    {
        $this->country = $country;
    }

    public function createSalePointAdditionalUser($inventoryId, $aditioanlUserId)
    {
        InventarioAdicionales::on($this->country)->create([
            'IDInventario' => $inventoryId,
            'IDUsuarioAdicional' => $aditioanlUserId
        ]);
    }

    /**
     * Retrieve the inventories associated with a specific user.
     *
     * @param int $userId The ID of the user whose inventories are being retrieved.
     * @return \Illuminate\Database\Eloquent\Collection|array A collection or array of inventories for the given user.
     */
    public function getInventoriesByUser(int $userId, int $inventoryId): \Illuminate\Database\Eloquent\Collection|array
    {
        return InventarioAdicionales::on($this->country)
            ->where('IDUsuarioAdicional', $userId)
            ->where('IDInventario', $inventoryId)
            ->whereHas('inventory', function(Builder $query){
                $query->where('Activo', 1);
            })
            ->get();
    }
}
