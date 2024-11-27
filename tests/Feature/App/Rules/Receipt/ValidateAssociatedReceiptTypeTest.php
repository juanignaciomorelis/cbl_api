<?php

namespace App\Rules\Receipt;

use Tests\TestCase;

class ValidateAssociatedReceiptTypeTest extends TestCase
{
    public function testPassesWithEmptyData(): void
    {
        $validateAssociation = new ValidateAssociatedReceiptType();
        $this->assertTrue($validateAssociation->passes('attribute', 'value'));
    }

    public function testPassesWithValidReceiptType(): void
    {
        $validateAssociation = new ValidateAssociatedReceiptType([
            'type' => 'FCA',
        ]);
        $this->assertTrue($validateAssociation->passes('attribute', '0001-00000001'));
    }

    public function testPassesWithInvalidReceiptType(): void
    {
        $validateAssociation = new ValidateAssociatedReceiptType([
            'type' => 'FCA',
        ]);
        $this->assertFalse($validateAssociation->passes('attribute', 'XFA 0001-00000001'));
    }

    public function testPassesWithValidReceiptTypeNCA(): void
    {
        $validateAssociation = new ValidateAssociatedReceiptType([
            'type' => 'NCA',
        ]);
        $this->assertTrue($validateAssociation->passes('attribute', 'FCA 0001-00000001'));
    }
}