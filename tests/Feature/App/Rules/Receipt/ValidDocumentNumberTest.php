<?php

namespace App\Rules\Receipt;

use App\Enums\DocumentTypeEnum;
use Tests\TestCase;

class ValidDocumentNumberTest extends TestCase
{
    public function testPassesWithValidDni()
    {
        $rule = new ValidDocumentNumber("AR", DocumentTypeEnum::DNI->value);
        $this->assertTrue($rule->passes("attribute", "12345678"));
    }

    public function testPassesWithInvalidDni()
    {
        $rule = new ValidDocumentNumber("AR", DocumentTypeEnum::DNI->value);
        $this->assertFalse($rule->passes("attribute", "123456"));
    }

    public function testPassesWithValidDocumentNumber()
    {
        $rule = new ValidDocumentNumber("AR", DocumentTypeEnum::CUIT->value);
        $this->assertTrue($rule->passes("attribute", "20991474421"));
    }

    public function testPassesWithInvalidDocumentNumber()
    {
        $rule = new ValidDocumentNumber("AR", DocumentTypeEnum::CUIT->value);
        $this->assertFalse($rule->passes("attribute", "123456789"));
    }

    public function testMessageReturnsEmptyString()
    {
        $rule = new ValidDocumentNumber("AR", DocumentTypeEnum::CUIT->value);
        $this->assertSame('', $rule->message());
    }
}
