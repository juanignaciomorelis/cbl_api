<?php

namespace Domain\Validation\Ar;

use App\Domain\Validation\Ar\ReceiptDetailValidationStrategy;
use Tests\TestCase;

class ReceiptDetailValidationStrategyTest extends TestCase
{
    private ReceiptDetailValidationStrategy $strategy;

    public function setUp(): void
    {
        parent::setUp();
        $this->strategy = new ReceiptDetailValidationStrategy;
    }

    public function testValid()
    {
        $data = [
            "items" => [
                [
                    "id" => 1,
                    "receipt_id" => 1,
                    "quantity" => 1,
                    "concept" => "concept",
                    "unit_price" => 1,
                    "vat" => 1,
                    "discount" => 1,
                    "concept_id" => null,
                    "subscription_id" => null,
                    "account_plan_id" => null,
                    "currency_id" => null,
                ],
            ],
        ];

        $rules = $this->strategy->getRules($data);

        $validator = validator($data, $rules, $this->strategy->getMessages(), $this->strategy->getAttributes());
        $this->assertTrue($validator->passes());
    }

    public function testInvalid()
    {
        $data = [
            "items" => [
                [
                    "id" => "invalid",
                    "receipt_id" => "invalid",
                    "quantity" => "invalid",
                    "concept" => "invalid",
                    "unit_price" => "invalid",
                    "vat" => "invalid",
                    "discount" => "invalid",
                    "concept_id" => "invalid",
                    "subscription_id" => "invalid",
                    "account_plan_id" => "invalid",
                    "currency_id" => "invalid",
                ],
            ],
        ];

        $rules = $this->strategy->getRules($data);

        $validator = validator($data, $rules, $this->strategy->getMessages(), $this->strategy->getAttributes());
        $this->assertFalse($validator->passes());
    }

    public function testValidWithEmptyData()
    {
        $data = [];

        $rules = $this->strategy->getRules($data);

        $validator = validator($data, $rules, $this->strategy->getMessages(), $this->strategy->getAttributes());
        $this->assertFalse($validator->passes());
    }

    public function testValidWithEmptyItems()
    {
        $data = [
            "items" => [],
        ];

        $rules = $this->strategy->getRules($data);

        $validator = validator($data, $rules, $this->strategy->getMessages(), $this->strategy->getAttributes());
        $this->assertFalse($validator->passes());
    }

    public function testValidWithEmptyItem()
    {
        $data = [
            "items" => [
                [],
            ],
        ];

        $rules = $this->strategy->getRules($data);

        $validator = validator($data, $rules, $this->strategy->getMessages(), $this->strategy->getAttributes());
        $this->assertFalse($validator->passes());
    }

    public function testValidWithEmptyItemFields()
    {
        $data = [
            "items" => [
                [
                    "id" => null,
                    "receipt_id" => null,
                    "quantity" => null,
                    "concept" => null,
                    "unit_price" => null,
                    "vat" => null,
                    "discount" => null,
                    "concept_id" => null,
                    "subscription_id" => null,
                    "account_plan_id" => null,
                    "currency_id" => null,
                ],
            ],
        ];

        $rules = $this->strategy->getRules($data);

        $validator = validator($data, $rules, $this->strategy->getMessages(), $this->strategy->getAttributes());
        $this->assertFalse($validator->passes());
    }
}