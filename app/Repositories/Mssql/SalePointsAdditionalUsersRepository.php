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

    /**
     * Retrieve sale points associated with a specific user and sale point ID.
     *
     * @param int $userId The ID of the user for which to retrieve sale points.
     * @param int $salePointId The ID of the sale point to filter the records.
     * @return \Illuminate\Database\Eloquent\Collection|array A collection or array of sale points matching the criteria.
     */
    public function getSalePointsByUser(int $userId, int $salePointId): \Illuminate\Database\Eloquent\Collection|array
    {
        return SalePointsAdditionalUsers::on($this->country)
            ->where('IDUsuarioAdicional', $userId)
            ->where('IDPuntoVenta', $salePointId)
            ->whereHas('salePoint', function($query){
                $query->whereNotNull('FechaBaja');
            })
            ->get();
    }
}
