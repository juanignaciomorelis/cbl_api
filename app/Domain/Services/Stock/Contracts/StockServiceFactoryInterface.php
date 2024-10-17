<?php

namespace App\Domain\Services\Stock\Contracts;

use App\Contracts\Inventory;

interface StockServiceFactoryInterface
{
    public function createStockOperator(): StockOperatorInterface;

    public function createConceptConfigurator(): ConceptConfiguratorInterface;

    public function createStockModifier(): StockModifierInterface;

    public function createInventoryService(): Inventory;
}