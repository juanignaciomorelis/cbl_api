<?php

namespace App\Repositories\Mssql;

use App\Models\Product;

class ProductRepository
{   
    private $userId;
    private string $dbCountry;

    public function __construct($userId, $dbCountry)
    {
        $this->userId = $userId;
        $this->dbCountry = $dbCountry;
    }

    public function getProductsIdsByCurrency(int $currencyId)
    {
        return Product::on($this->dbCountry)->select('IDConcepto')->where([
            'IDUsuario' => $this->userId,
            'IDMoneda' => $currencyId,
            'Estado' => 'A'
        ])->get();
    }

}