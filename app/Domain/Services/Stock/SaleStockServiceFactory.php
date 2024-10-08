<?php

namespace App\Domain\Services\Stock;

use App\Domain\Services\Stock\Contracts\ConceptConfiguratorInterface;
use App\Domain\Services\Stock\Contracts\StockModifierInterface;
use App\Domain\Services\Stock\Contracts\StockOperatorInterface;
use App\Domain\Services\Stock\Contracts\StockServiceFactoryInterface;

class SaleStockServiceFactory implements StockServiceFactoryInterface
{

    /**
     * @return StockOperatorInterface
     */
    public function createStockOperator(): StockOperatorInterface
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
}