<?php

namespace App\Domain\Services\Stock;

use App\Domain\Services\Stock\Contracts\StockServiceFactoryInterface;

class StockServiceFactory
{
    public static function handle(string $factoryClass): StockServiceFactoryInterface
    {
        if (!in_array(StockServiceFactoryInterface::class, class_implements($factoryClass))) {
            throw new \InvalidArgumentException("Class $factoryClass must implement " . StockServiceFactoryInterface::class);
        }

        return new $factoryClass();
    }
}