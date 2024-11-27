<?php

namespace Domain\Validation;

use App\Domain\Validation\ReceiptValidationInterface;
use App\Domain\Validation\ReceiptValidationStrategyFactory;
use App\Models\Usuario;
use Tests\TestCase;

class ReceiptValidationStrategyFactoryTest extends TestCase
{
    public function testCreate(): void
    {
        $user = new Usuario(['IDUsuario' => 2]);
        $country = 'ar';
        $email = 'test@example.com';
        $planEndDate = now();

        $strategy = ReceiptValidationStrategyFactory::create($user, $email, $country, $planEndDate);

        $this->assertInstanceOf(ReceiptValidationInterface::class, $strategy);
    }

    public function testCreateThrowsException(): void
    {
        $user = new Usuario(['IDUsuario' => 2]);
        $country = 'us';
        $email = 'test@example.com';
        $planEndDate = now();

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Receipt validation strategy for country '{$country}' not found.");

        ReceiptValidationStrategyFactory::create($user, $email, $country, $planEndDate);
    }
}