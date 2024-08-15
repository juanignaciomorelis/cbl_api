<?php

namespace Domain\Strategy;

use App\Domain\Strategy\Ar\ReceiptStrategy;
use App\Domain\Strategy\ReceiptStrategyFactory;
use App\Domain\Strategy\ReceiptStrategyInterface;
use Tests\TestCase;

class ReceiptStrategyFactoryTest extends TestCase
{
    public function testCreateReturnsCorrectStrategyInstance()
    {
        $userId = 1;
        $country = 'ar';

        $strategy = ReceiptStrategyFactory::create($userId, $country);

        $this->assertInstanceOf(ReceiptStrategyInterface::class, $strategy);
        $this->assertInstanceOf(ReceiptStrategy::class, $strategy);
    }

    public function testCreateThrowsExceptionForInvalidCountry()
    {
        $userId = 1;
        $country = 'invalidCountry';

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Receipt strategy for country '{$country}' not found.");

        ReceiptStrategyFactory::create($userId, $country);
    }

}