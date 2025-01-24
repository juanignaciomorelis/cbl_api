<?php

namespace App\Rules\Receipt;

use Tests\TestCase;

class ExportInvoiceVatRuleTest extends TestCase
{
    public function testPassesWhenDataDoesNotHaveItems()
    {
        $rule = new ExportInvoiceVatRule(['other_key' => 'value']);
        $this->assertTrue($rule->passes('attribute', 'FCE'));
    }

    public function testPassesWhenValueNotInInvalidTypes()
    {
        $rule = new ExportInvoiceVatRule(['items' => [['vat' => 10]]]);
        $this->assertTrue($rule->passes('attribute', 'VALID_TYPE'));
    }

    public function testPassesWhenValueInInvalidTypesAndItemsEmpty()
    {
        $rule = new ExportInvoiceVatRule(['items' => []]);
        $this->assertTrue($rule->passes('attribute', 'FCE'));
    }

    public function testFailsWhenValueInInvalidTypesAndItemsContainVatGreaterThanZero()
    {
        $rule = new ExportInvoiceVatRule(['items' => [['vat' => 10]]]);
        $this->assertFalse($rule->passes('attribute', 'FCE'));
    }

    public function testPassesWhenValueInInvalidTypesAndItemsDoNotContainVatGreaterThanZero()
    {
        $rule = new ExportInvoiceVatRule(['items' => [['vat' => 0]]]);
        $this->assertTrue($rule->passes('attribute', 'FCE'));
    }
}