<?php
namespace Tests\Feature\App\Rules\Receipt;

use App\Rules\Receipt\ValidJurisdiction;
use Tests\TestCase;

class ValidJurisdictionTest extends TestCase
{
    public function testPassesMethodWithValidValues()
    {
        $rule = new ValidJurisdiction(1);
        $this->assertTrue($rule->passes('attribute',1));
    }

    public function testPassesMethodWithInvalidValues()
    {
        $rule = new ValidJurisdiction(1);
        $this->assertFalse($rule->passes('attribute',0));
        $rule = new ValidJurisdiction(0);
        $this->assertFalse($rule->passes('attribute',1));
    }



    public function testMessageMethodWithNoParameter()
    {
        $rule = new ValidJurisdiction(0);
        $this->assertEquals('', $rule->message());
    }
}
