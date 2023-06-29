<?php

namespace App\Http\Services;

use App\Models\Product;
use App\Repositories\Mssql\ProductComboRepository;

class ProductComboService
{

    private int $userId;
    private string $dbCountry;

    public function __construct(int $userId, string $dbCountry) {
        $this->userId = $userId;
        $this->dbCountry = $dbCountry;
    }

    public function getComboIdsByProductId(int $productId)
    {   
        $productRepository = new ProductComboRepository($this->userId, $this->dbCountry);
        return $productRepository->getComboIdsByProductId($productId);
    }
}
