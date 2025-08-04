<?php

namespace App\Repositories\Mssql;

use App\Models\SalePointsAdditionalUsers;
use App\Providers\Addons\Facades\JWTAuth;

class SalePointsAdditionalUsersRepository
{
    private string $country;

    public function __construct(string $country)
    {
        $this->country = $country;
    }

    public function createSalePointAdditionalUser($salePointId, $aditioanlUserId)
    {
        SalePointsAdditionalUsers::on($this->country)->create([
            'IDPuntoVenta' => $salePointId,
            'IDUsuarioAdicional' => $aditioanlUserId
        ]);
    }
}