<?php

namespace App\Domain\Services\Stock\Contracts;

use App\Models\Compras;
use App\Models\Receipt;
use App\Models\Usuario;

interface StockModifierInterface
{
    public function modify(
        Usuario $user,
        Receipt|Compras $model,
        string $description,
        bool $conceptChange = true,
        bool $salesOrderChange = false,
        bool $isAddition = true,
        bool $isNew = true
    ): void;
}