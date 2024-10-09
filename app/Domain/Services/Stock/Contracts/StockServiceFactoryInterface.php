<?php

namespace App\Domain\Services\Stock\Contracts;

interface StockServiceFactoryInterface
{
    public function createStockOperator(): StockOperatorInterface;

    public function createConceptConfigurator(): ConceptConfiguratorInterface;

    public function createStockModifier(): StockModifierInterface;
}