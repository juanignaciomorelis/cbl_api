<?php

namespace App\Http\Services;

use App\Models\Product;
use App\Repositories\Mssql\ProductRepository;

class ProductService
{

    private int $userId;
    private string $dbCountry;

    public function __construct(int $userId, string $dbCountry) {
        $this->userId = $userId;
        $this->dbCountry = $dbCountry;
    }

    public function getProductsIdsByCurrency(int $currencyId): \Illuminate\Database\Eloquent\Collection
    {   
        $productRepository = new ProductRepository($this->userId, $this->dbCountry);
        return $productRepository->getProductsIdsByCurrency($currencyId);
    }
}
