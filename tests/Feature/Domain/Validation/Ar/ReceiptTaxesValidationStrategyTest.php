<?php

namespace Domain\Validation\Ar;

use App\Domain\Validation\Ar\ReceiptTaxesValidationStrategy;
use Tests\TestCase;

class ReceiptTaxesValidationStrategyTest extends TestCase
{
    private ReceiptTaxesValidationStrategy $receiptTaxesValidationStrategy;

    public function setUp(): void
    {
        parent::setUp();
        $this->receiptTaxesValidationStrategy = new ReceiptTaxesValidationStrategy();
    }

    public function testGetRules(): void
    {
        $result = $this->receiptTaxesValidationStrategy->getRules();
        $this->assertIsArray($result);
        $this->assertArrayHasKey('taxes', $result);
        $this->assertIsArray($result['taxes']);
        $this->assertContains('required', $result['taxes']);
        $this->assertContains('array', $result['taxes']);
    }

    public function testGetMessages(): void
    {
        $result = $this->receiptTaxesValidationStrategy->getMessages();
        $this->assertIsArray($result);
        $this->assertArrayHasKey('taxes.*.receipt_id.integer', $result);
        $this->assertArrayHasKey('taxes.*.vat.required', $result);
        $this->assertArrayHasKey('taxes.*.vat.numeric', $result);
        $this->assertArrayHasKey('taxes.*.tax_base.numeric', $result);
        $this->assertArrayHasKey('taxes.*.description.string', $result);
        $this->assertArrayHasKey('taxes.*.amount.numeric', $result);
        $this->assertArrayHasKey('taxes.*.type.integer', $result);
    }

    public function testGetAttributes(): void
    {
        $result = $this->receiptTaxesValidationStrategy->getAttributes();
        $this->assertIsArray($result);
        $this->assertArrayHasKey('taxes', $result);
    }

    public function testValid()
    {
        $data = [
            'taxes' => [
                [
                    'receipt_id' => 1,
                    'vat' => 0.2,
                    'tax_base' => 100,
                    'description' => 'test description',
                    'amount' => 123,
                    'type' => 1
                ]
            ]
        ];
        $validator = validator($data, $this->receiptTaxesValidationStrategy->getRules(), $this->receiptTaxesValidationStrategy->getMessages());
        $this->assertTrue($validator->passes());
    }

    public function testInvalid()
    {
        $data = [
            'taxes' => [
                [
                    'receipt_id' => 'invalid',
                    'vat' => 'invalid',
                    'tax_base' => 'invalid',
                    'description' => 'invalid',
                    'amount' => 'invalid',
                    'type' => 'invalid'
                ]
            ]
        ];
        $validator = validator($data, $this->receiptTaxesValidationStrategy->getRules(), $this->receiptTaxesValidationStrategy->getMessages());
        $this->assertFalse($validator->passes());
    }

    public function testValidWithEmptyData()
    {
        $data = [
            'taxes' => []
        ];
        $validator = validator($data, $this->receiptTaxesValidationStrategy->getRules(), $this->receiptTaxesValidationStrategy->getMessages());
        $this->assertTrue($validator->fails());
    }

    public function testValidWithEmptyReceiptId()
    {
        $data = [
            'taxes' => [
                [
                    'receipt_id' => null,
                    'vat' => 0.2,
                    'tax_base' => 100,
                    'description' => 'test description',
                    'amount' => 123,
                    'type' => 1
                ]
            ]
        ];
        $validator = validator($data, $this->receiptTaxesValidationStrategy->getRules(), $this->receiptTaxesValidationStrategy->getMessages());
        $this->assertTrue($validator->passes());
    }

    public function testValidWithEmptyTaxBase()
    {
        $data = [
            'taxes' => [
                [
                    'receipt_id' => 1,
                    'vat' => 0.2,
                    'tax_base' => null,
                    'description' => 'test description',
                    'amount' => 123,
                    'type' => 1
                ]
            ]
        ];
        $validator = validator($data, $this->receiptTaxesValidationStrategy->getRules(), $this->receiptTaxesValidationStrategy->getMessages());
        $this->assertTrue($validator->passes());
    }

    public function testValidWithEmptyDescription()
    {
        $data = [
            'taxes' => [
                [
                    'receipt_id' => 1,
                    'vat' => 0.2,
                    'tax_base' => 100,
                    'description' => null,
                    'amount' => 123,
                    'type' => 1
                ]
            ]
        ];
        $validator = validator($data, $this->receiptTaxesValidationStrategy->getRules(), $this->receiptTaxesValidationStrategy->getMessages());
        $this->assertTrue($validator->passes());
    }

    public function testValidWithEmptyAmount()
    {
        $data = [
            'taxes' => [
                [
                    'receipt_id' => 1,
                    'vat' => 0.2,
                    'tax_base' => 100,
                    'description' => 'test description',
                    'amount' => null,
                    'type' => 1
                ]
            ]
        ];
        $validator = validator($data, $this->receiptTaxesValidationStrategy->getRules(), $this->receiptTaxesValidationStrategy->getMessages());
        $this->assertTrue($validator->passes());
    }

    public function testValidWithEmptyType()
    {
        $data = [
            'taxes' => [
                [
                    'receipt_id' => 1,
                    'vat' => 0.2,
                    'tax_base' => 100,
                    'description' => 'test description',
                    'amount' => 123,
                    'type' => null
                ]
            ]
        ];
        $validator = validator($data, $this->receiptTaxesValidationStrategy->getRules(), $this->receiptTaxesValidationStrategy->getMessages());
        $this->assertTrue($validator->passes());
    }
}