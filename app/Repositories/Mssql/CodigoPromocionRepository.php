<?php

namespace App\Repositories\Mssql;
use App\Models\CodigosPromocion;


class CodigoPromocionRepository
{   
    private string $country;
    private int $idUser;

    public function __construct(string $country, int $idUser)
    {
        $this->country = $country;
        $this->idUser = $idUser;
    }

    public function getPromotioCode(string $promotionCode)
    {
        return CodigosPromocion::on($this->country)->where('CodigoPromo', $promotionCode)->first();
    }
}