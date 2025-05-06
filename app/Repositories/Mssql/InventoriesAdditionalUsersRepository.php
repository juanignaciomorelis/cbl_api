<?php

namespace App\Repositories\Mssql;

use App\Models\InventarioAdicionales;
use App\Providers\Addons\Facades\JWTAuth;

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
}