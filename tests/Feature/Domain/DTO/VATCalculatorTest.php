<?php

namespace Domain\DTO;

use App\Domain\DTO\InvoiceDetailDTOInterface;
use App\Domain\DTO\VATCalculator;
use Tests\TestCase;

class VATCalculatorTest extends TestCase
{
    private VATCalculator $vatCalculator;

    public function setUp(): void
    {
        parent::setUp();
        $this->vatCalculator = new VATCalculator();
    }

    public function testCalculateVatAmountWithValidData()
    {
        $item = $this->createMock(InvoiceDetailDTOInterface::class);
        $item->method('getApplyPerceptionRG5329')->willReturn(true);
        $item->method('getVat')->willReturn(10.0);
        $item->method('getUnitPrice')->willReturn(100.0);
        $item->method('getQuantity')->willReturn(2.0);
        $item->method('getDiscount')->willReturn(10.0);

        $vatAmount = $this->vatCalculator->calculateVatAmount([$item], 10.0, 20.0);

        $this->assertEquals(36.0, $vatAmount);
    }

    public function testCalculateVatAmountWithNonApplicableItems()
    {
        $item = $this->createMock(InvoiceDetailDTOInterface::class);
        $item->method('getApplyPerceptionRG5329')->willReturn(false);

        $vatAmount = $this->vatCalculator->calculateVatAmount([$item], 10.0, 20.0);

        $this->assertEquals(0.0, $vatAmount);
    }

    public function testCalculateVatAmountWithDifferentVatTypes()
    {
        $item1 = $this->createMock(InvoiceDetailDTOInterface::class);
        $item1->method('getApplyPerceptionRG5329')->willReturn(true);
        $item1->method('getVat')->willReturn(10.0);
        $item1->method('getUnitPrice')->willReturn(100.0);
        $item1->method('getQuantity')->willReturn(2.0);
        $item1->method('getDiscount')->willReturn(10.0);

        $item2 = $this->createMock(InvoiceDetailDTOInterface::class);
        $item2->method('getApplyPerceptionRG5329')->willReturn(true);
        $item2->method('getVat')->willReturn(15.0);
        $item2->method('getUnitPrice')->willReturn(100.0);
        $item2->method('getQuantity')->willReturn(2.0);
        $item2->method('getDiscount')->willReturn(10.0);

        $vatAmount = $this->vatCalculator->calculateVatAmount([$item1, $item2], 10.0, 20.0);

        $this->assertEquals(36.0, $vatAmount);
    }
}