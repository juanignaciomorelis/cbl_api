<?php
namespace Tests\Feature\App\Rules\Receipt;

use App\Enums\ReceiptTypeEnum;
use App\Rules\Receipt\ValidReceiptNumberRule;
use Tests\TestCase;

class ValidReceiptNumberRuleTest extends TestCase
{
    public function test_passes_returns_true_when_mode_and_type_are_empty()
    {
        $rule = new ValidReceiptNumberRule(null, null);
        $this->assertTrue($rule->passes('attribute', 'value'));
    }

    public function test_passes_returns_true_when_mode_is_E()
    {
        $rule = new ValidReceiptNumberRule('E', null);
        $this->assertTrue($rule->passes('attribute', 'value'));
    }

    public function test_passes_returns_true_when_type_not_COT_or_NCT()
    {
        $rule = new ValidReceiptNumberRule(null, ReceiptTypeEnum::FCA->value);
        $this->assertTrue($rule->passes('attribute', 'value'));
    }

    public function test_passes_returns_false_when_type_is_COT_or_NCT_and_mode_not_E()
    {
        $rule = new ValidReceiptNumberRule(null, ReceiptTypeEnum::COT->value);
        $this->assertFalse($rule->passes('attribute', 'value'));
        $rule = new ValidReceiptNumberRule(null, ReceiptTypeEnum::NCT->value);
        $this->assertFalse($rule->passes('attribute', 'value'));
    }
}
