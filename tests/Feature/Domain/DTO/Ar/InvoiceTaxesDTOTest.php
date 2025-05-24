<?php

namespace Domain\DTO\Ar;

use App\Domain\DTO\Ar\Invoice\InvoiceTaxesDTO;
use Tests\TestCase;

class InvoiceTaxesDTOTest extends TestCase
{
    private InvoiceTaxesDTO $invoiceTaxesDTO;

    public function testSetSubtotal(): void
    {
        $payload = [
            'iva' => 0.2,
            'tax_base' => 100,
            'amount' => 123,
            'description' => 'test description',
            'type' => 1
        ];
        $this->invoiceTaxesDTO = new InvoiceTaxesDTO($payload);
        $this->invoiceTaxesDTO->setSubtotal(100);

        $result = $this->invoiceTaxesDTO->toArray();
        $this->assertIsArray($result);
        $this->assertArrayHasKey('Importe', $result);
        $this->assertEquals(123.0, $result['Importe']);
    }

    public function testGetId(): void
    {
        $payload = [
            'iva' => 0.2,
            'tax_base' => 100,
            'amount' => 123,
            'description' => 'test description',
            'type' => 1
        ];
        $this->invoiceTaxesDTO = new InvoiceTaxesDTO($payload);
        $this->invoiceTaxesDTO->setId(1);

        $result = $this->invoiceTaxesDTO->getId();
        $this->assertIsInt($result);
        $this->assertEquals(1, $result);
    }

    public function testToArray(): void
    {
        $payload = [
            'iva' => 0,
            'tax_base' => 100,
            'amount' => 123,
            'description' => 'test description',
            'type' => 1
        ];
        $this->invoiceTaxesDTO = new InvoiceTaxesDTO($payload);

        $result = $this->invoiceTaxesDTO->toArray();
        $this->assertIsArray($result);
        $this->assertArrayHasKey('Iva', $result);
        $this->assertArrayHasKey('BaseImp', $result);
        $this->assertArrayHasKey('Importe', $result);
        $this->assertArrayHasKey('Descripcion', $result);
        $this->assertArrayHasKey('Tipo', $result);

        $this->assertEquals(0, $result['Iva']);
        $this->assertEquals(100, $result['BaseImp']);
        $this->assertEquals(123, $result['Importe']);
        $this->assertEquals('test description', $result['Descripcion']);
        $this->assertEquals(1, $result['Tipo']);
    }

    public function testToArrayWithIva()
    {
        $payload = [
            'vat' => 0.2,
            'tax_base' => 100,
            'amount' => 123,
            'description' => 'test description',
            'type' => 1
        ];
        $this->invoiceTaxesDTO = new InvoiceTaxesDTO($payload);

        $result = $this->invoiceTaxesDTO->toArray();
        $this->assertIsArray($result);
        $this->assertArrayHasKey('Iva', $result);
        $this->assertArrayHasKey('BaseImp', $result);
        $this->assertArrayHasKey('Importe', $result);
        $this->assertArrayHasKey('Descripcion', $result);
        $this->assertArrayHasKey('Tipo', $result);

        $this->assertEquals(0.2, $result['Iva']);
        $this->assertEquals(100, $result['BaseImp']);
        $this->assertEquals(123, $result['Importe']);
        $this->assertEquals('Impuestos Internos', $result['Descripcion']);
        $this->assertEquals(4, $result['Tipo']);
    }
}
