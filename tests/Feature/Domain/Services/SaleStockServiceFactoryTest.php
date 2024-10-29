<?php

namespace Tests\Feature\Domain\Services;

use App\Domain\Services\Stock\Contracts\ConceptConfiguratorInterface;
use App\Domain\Services\Stock\Contracts\StockModifierInterface;
use App\Domain\Services\Stock\Contracts\StockOperatorInterface;
use App\Domain\Services\Stock\SaleStockModifier;
use App\Domain\Services\Stock\SaleStockOperator;
use App\Domain\Services\Stock\SaleStockServiceFactory;
use App\Domain\Services\Stock\StockConceptConfigurator;
use Tests\TestCase;

class SaleStockServiceFactoryTest extends TestCase
{

    /** @test */
    public function it_creates_a_stock_operator()
    {
        $saleStockServiceFactory = new SaleStockServiceFactory();

        $result = $saleStockServiceFactory->createStockOperator();
        $this->assertInstanceOf(StockOperatorInterface::class, $result);
        $this->assertInstanceOf(SaleStockOperator::class, $result);
    }

    /** @test */
    public function it_creates_a_concept_configurator()
    {
        $saleStockServiceFactory = new SaleStockServiceFactory();

        $result = $saleStockServiceFactory->createConceptConfigurator();
        $this->assertInstanceOf(ConceptConfiguratorInterface::class, $result);
        $this->assertInstanceOf(StockConceptConfigurator::class, $result);
    }

    /** @test */
    public function it_creates_a_stock_modifier()
    {
        $saleStockServiceFactory = new SaleStockServiceFactory();

        $result = $saleStockServiceFactory->createStockModifier();
        $this->assertInstanceOf(StockModifierInterface::class, $result);
        $this->assertInstanceOf(SaleStockModifier::class, $result);
    }
}