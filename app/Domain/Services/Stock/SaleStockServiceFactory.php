<?php

namespace App\Domain\Services\Stock;

use App\Contracts\Inventory;
use App\Domain\Services\Stock\Contracts\ConceptConfiguratorInterface;
use App\Domain\Services\Stock\Contracts\SalesStockOperatorInterface;
use App\Domain\Services\Stock\Contracts\StockModifierInterface;
use App\Domain\Services\Stock\Contracts\StockServiceFactoryInterface;
use App\Http\Services\InventoryService;
use App\Repositories\Mssql\InventariosRepository;

class SaleStockServiceFactory implements StockServiceFactoryInterface
{

    /**
     * @return SalesStockOperatorInterface
     */
    public function createStockOperator(): SalesStockOperatorInterface
    {
        return new SaleStockOperator();
    }

    /**
     * @return ConceptConfiguratorInterface
     */
    public function createConceptConfigurator(): ConceptConfiguratorInterface
    {
        return new StockConceptConfigurator();
    }

    public function createStockModifier(): StockModifierInterface
    {
        return new SaleStockModifier($this);
    }

    public function createInventoryService(): Inventory
    {
        return new InventoryService(new InventariosRepository);
    }
}