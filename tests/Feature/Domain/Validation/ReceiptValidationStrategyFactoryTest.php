<?php

namespace Domain\Validation;

use App\Domain\Validation\ReceiptValidationInterface;
use App\Domain\Validation\ReceiptValidationStrategyFactory;
use Tests\TestCase;

class ReceiptValidationStrategyFactoryTest extends TestCase
{
    public function testCreate(): void
    {
        $userId = 1;
        $country = 'ar';

        $strategy = ReceiptValidationStrategyFactory::create($userId, $country);

        $this->assertInstanceOf(ReceiptValidationInterface::class, $strategy);
    }

    public function testCreateThrowsException(): void
    {
        $userId = 1;
        $country = 'invalid';

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Receipt validation strategy for country '{$country}' not found.");

        ReceiptValidationStrategyFactory::create($userId, $country);
    }
}