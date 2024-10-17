<?php

namespace App\Domain\Services\Stock\Contracts;

use App\Enums\StockMovementTypeEnum;
use App\Models\Compras;
use App\Models\Receipt;
use App\Models\Usuario;

interface StockModifierInterface
{
    /**
     * @param Usuario $user
     * @param Receipt|Compras $model
     * @param string $description
     * @param StockMovementTypeEnum $movementType
     * @param bool $conceptChange
     * @param bool $salesOrderChange
     * @param bool $isAddition
     * @param bool $isNew
     * @return void
     */
    public function modify(
        Usuario               $user,
        Receipt|Compras       $model,
        string                $description,
        StockMovementTypeEnum $movementType,
        bool                  $conceptChange = true,
        bool                  $salesOrderChange = false,
        bool                  $isAddition = true,
        bool                  $isNew = true
    ): void;

    public function modifyReservation(
        Usuario $user,
        array   $concepts,
        string  $description,
        ?int    $inventoryId,
        bool    $isAddition = true,
        ?int    $integrationId = null,
        bool    $isfullFilment = true,
        bool    $notifyIntegration = true,
        bool    $isNew = true,
    );
}