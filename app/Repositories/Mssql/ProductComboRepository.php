<?php

namespace App\Repositories\Mssql;

use App\Models\ProductCombo;

class ProductComboRepository
{   
    private $userId;
    private string $dbCountry;

    public function __construct($userId, $dbCountry)
    {
        $this->userId = $userId;
        $this->dbCountry = $dbCountry;
    }

    public function getComboIdsByProductId(int $productId)
    {
        return ProductCombo::on($this->dbCountry)->select('IDConceptoCombo')->where([
            'IDConceptoItem' => $productId
        ])->get();
    }

}