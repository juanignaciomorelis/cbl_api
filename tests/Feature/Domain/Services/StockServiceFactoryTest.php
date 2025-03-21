<?php

namespace Tests\Feature\Domain\Services;

use App\Domain\Services\Stock\Contracts\StockServiceFactoryInterface;
use App\Domain\Services\Stock\StockServiceFactory;
use Tests\TestCase;

class StockServiceFactoryTest extends TestCase
{
    public function testHandleWithCorrectClass()
    {
        $mockClass = $this->createMock(StockServiceFactoryInterface::class);
        $this->assertInstanceOf(
            StockServiceFactoryInterface::class,
            StockServiceFactory::handle(get_class($mockClass))
        );
    }

    public function testHandleWithIncorrectClass()
    {
        $this->expectException(\InvalidArgumentException::class);
        StockServiceFactory::handle(\PHPUnit\Framework\TestCase::class);
    }
}