<?php
namespace Tests\Feature\App\Rules\Receipt;

use App\Enums\ReceiptTypeEnum;
use App\Rules\Receipt\ReceiptTypeAndModeValidatorRule;
use Tests\TestCase;

class ValidReceiptNumberRuleTest extends TestCase
{
    public function test_passes_returns_true_when_mode_and_type_are_empty()
    {
        $rule = new ReceiptTypeAndModeValidatorRule(null, null);
        $this->assertTrue($rule->passes('attribute', 'value'));
    }

    public function test_passes_returns_true_when_mode_is_E()
    {
        $rule = new ReceiptTypeAndModeValidatorRule('E', null);
        $this->assertTrue($rule->passes('attribute', 'value'));
    }

    public function test_passes_returns_true_when_type_not_COT_or_NCT()
    {
        $rule = new ReceiptTypeAndModeValidatorRule(null, ReceiptTypeEnum::FCA->value);
        $this->assertTrue($rule->passes('attribute', 'value'));
    }

    public function test_passes_returns_false_when_type_is_COT_or_NCT_and_mode_not_E()
    {
        $rule = new ReceiptTypeAndModeValidatorRule(null, ReceiptTypeEnum::COT->value);
        $this->assertFalse($rule->passes('attribute', 'value'));
        $rule = new ReceiptTypeAndModeValidatorRule(null, ReceiptTypeEnum::NCT->value);
        $this->assertFalse($rule->passes('attribute', 'value'));
    }
}
