<?php

namespace App\Rules\Receipt;

use Tests\TestCase;

class ExportInvoicePerceptionRuleTest extends TestCase
{
    public function testPassesWithoutVatPerceptionAndPerceptionIIBB(): void
    {
        $data = ['attribute' => 'type'];
        $rule = new ExportInvoicePerceptionRule($data);
        $this->assertTrue($rule->passes('type', 'FCE'));
    }

    public function testPassesWithDataButValidType(): void
    {
        $data = ['vat_perception' => 1, 'perception_iibb' => 1];
        $rule = new ExportInvoicePerceptionRule($data);
        $this->assertTrue($rule->passes('type', 'MYF'));
    }

    public function testFailWithInvalidType(): void
    {
        $data = ['vat_perception' => 1, 'perception_iibb' => 1];
        $rule = new ExportInvoicePerceptionRule($data);
        $this->assertFalse($rule->passes('type', 'FCE'));
    }

    public function testMessage()
    {
        $rule = new ExportInvoicePerceptionRule([]);
        $this->assertEquals('', $rule->message());
    }
}