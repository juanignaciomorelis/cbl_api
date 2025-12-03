<?php

namespace Domain\DTO\Ar;

use App\Domain\DTO\Ar\Invoice\InvoiceDetailDTO;
use App\Models\Concept;
use App\Repositories\Mssql\ConceptsRepository;
use Mockery\MockInterface;
use Tests\TestCase;

class InvoiceDetailDTOTest extends TestCase
{
    private array $testData = [
        'id' => 1,
        'receipt_id' => 1,
        'quantity' => 5,
        'concept' => 'Test Concept',
        'unit_price' => 150.50,
        'vat' => 15,
        'discount' => 5,
        'concept_id' => null,
        'subscription_id' => null,
        'account_plan_id' => null,
        'currency_id' => null,
        'category_id' => null,
        'inventory_id' => null,
    ];

    public function testConstruct()
    {
        $invoiceDetailDTO = new InvoiceDetailDTO(1, 'ar', $this->testData);

        $this->assertEquals($this->testData['id'], $invoiceDetailDTO->getId());
        $this->assertEquals($this->testData['quantity'], $invoiceDetailDTO->getQuantity());
        $this->assertEquals($this->testData['unit_price'], $invoiceDetailDTO->getUnitPrice());
        $this->assertEquals($this->testData['vat'], $invoiceDetailDTO->getVat());
        $this->assertEquals($this->testData['discount'], $invoiceDetailDTO->getDiscount());
    }

    public function testToArray()
    {
        $invoiceDetailDTO = new InvoiceDetailDTO(1, 'ar', $this->testData);
        $result = $invoiceDetailDTO->toArray();

        $this->assertEquals($this->testData['quantity'], $result['Cantidad']);
        $this->assertEquals($this->testData['concept'], $result['Concepto']);
        $this->assertEquals($this->testData['unit_price'], $result['PrecioUnitario']);
        $this->assertEquals($this->testData['vat'], $result['Iva']);
        $this->assertEquals($this->testData['discount'], $result['Bonificacion']);
    }

    public function testGetUnitPriceWithoutVat_discountApplied()
    {
        $invoiceDetailDTO = new InvoiceDetailDTO(1, 'ar', $this->testData);
        $expectedValue = $this->testData['unit_price'] - ($this->testData['unit_price'] * $this->testData['discount'] / 100);

        $this->assertEquals($expectedValue, $invoiceDetailDTO->getUnitPriceWithoutVat());
    }

    public function testGetUnitPriceWithoutVat_noDiscountApplied()
    {
        $this->testData['discount'] = 0;
        $invoiceDetailDTO = new InvoiceDetailDTO(1, 'ar', $this->testData);

        $this->assertEquals($this->testData['unit_price'], $invoiceDetailDTO->getUnitPriceWithoutVat());
    }

    public function testGetUnitPriceWithVat_discountApplied()
    {
        $invoiceDetailDTO = new InvoiceDetailDTO(1, 'ar', $this->testData);
        $discount = $this->testData['unit_price'] - $this->testData['unit_price'] * $this->testData['discount'] / 100;
        $expectedValue = $discount + $discount * $this->testData['vat'] / 100;
        $this->assertEquals($expectedValue, $invoiceDetailDTO->getUnitPriceWithVat());
    }

    public function testGetUnitPriceWithVatWithoutDiscount_noDiscountApplied()
    {
        $this->testData['discount'] = 0;
        $invoiceDetailDTO = new InvoiceDetailDTO(1, 'ar', $this->testData);
        $actualValue = $invoiceDetailDTO->getUnitPriceWithVatWithoutDiscount();
        $expectedValue = $this->testData['unit_price'] + ($this->testData['unit_price'] * $this->testData['vat'] / 100);

        $this->assertEquals($expectedValue, $actualValue);
    }

    public function testUnitPriceWithoutVatOrDiscount()
    {
        $this->testData['discount'] = 0;
        $this->testData['vat'] = 0;
        $invoiceDetailDTO = new InvoiceDetailDTO(1, 'ar', $this->testData);

        $this->assertEquals($this->testData['unit_price'], $invoiceDetailDTO->getUnitPriceWithVat());
    }

    public function testGetTotalWithoutVat_noDiscountApplied()
    {
        $this->testData['discount'] = 0;
        $invoiceDetailDTO = new InvoiceDetailDTO(1, 'ar', $this->testData);
        $actualValue = $invoiceDetailDTO->getTotalWithoutVat();
        $expectedValue = $this->testData['quantity'] * $invoiceDetailDTO->getUnitPriceWithoutVat();

        $this->assertEquals($expectedValue, $actualValue);
    }

    public function testGetTotalWithoutVat_discountApplied()
    {
        $invoiceDetailDTO = new InvoiceDetailDTO(1, 'ar', $this->testData);
        $actualValue = $invoiceDetailDTO->getTotalWithoutVat();
        $expectedValue = $this->testData['quantity'] * $invoiceDetailDTO->getUnitPriceWithoutVat();

        $this->assertEquals($expectedValue, $actualValue);
    }

    public function testGetTotalWithVat_noDiscountApplied()
    {
        $this->testData['discount'] = 0;
        $invoiceDetailDTO = new InvoiceDetailDTO(1, 'ar', $this->testData);
        $actualValue = $invoiceDetailDTO->getTotalWithVat();
        $expectedValue = $this->testData['quantity'] * $invoiceDetailDTO->getUnitPriceWithVat();

        $this->assertEquals($expectedValue, $actualValue);
    }

    public function testGetTotalWithVat_discountApplied()
    {
        $invoiceDetailDTO = new InvoiceDetailDTO(1, 'ar', $this->testData);
        $actualValue = $invoiceDetailDTO->getTotalWithVat();
        $expectedValue = $this->testData['quantity'] * $invoiceDetailDTO->getUnitPriceWithVat();

        $this->assertEquals($expectedValue, $actualValue);
    }

    public function testGetApplyPerceptionRG5329()
    {
        $invoiceDetailDTO = new InvoiceDetailDTO(1, 'ar', $this->testData);
        $this->assertFalse($invoiceDetailDTO->getApplyPerceptionRG5329());
    }

    public function testGetApplyPerceptionRG5329WithVat()
    {
        $this->testData['concept_id'] = 1;
        $concept = new Concept;
        $concept->AplicaRG5329 = true;
        $this->mock(ConceptsRepository::class, function (MockInterface $mock) use ($concept) {
            $mock->shouldReceive('getConceptById')
                ->with($this->testData['concept_id'])
                ->andReturn($concept);
        });

        $invoiceDetailDTO = new InvoiceDetailDTO(1, 'ar', $this->testData);
        $this->assertTrue($invoiceDetailDTO->getApplyPerceptionRG5329());
    }
    public function testToArrayFilterNullValues()
    {
        $this->item['discount'] = null;
        $this->invoiceDetailDTO = new InvoiceDetailDTO(1, 'ar', $this->item);

        $expectedArray = [
            'Bonificacion' => '0.00',
        ];

        $this->assertEquals($expectedArray, $this->invoiceDetailDTO->toArray());
    }
}
