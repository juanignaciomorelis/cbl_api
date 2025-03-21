<?php

namespace Tests\Feature\App\Rules\Receipt;

use App\Enums\ModeTypeEnum;
use App\Enums\ReceiptTypeEnum;
use App\Repositories\Mssql\ReceiptRepository;
use App\Rules\Receipt\ValidateCorrelative;
use Tests\TestCase;

class ValidateCorrelativeTest extends TestCase
{
    public function testPassesReturnsTrueWhenPayloadDoesNotContainRequiredFields()
    {
        $payload = [];
        $rule = new ValidateCorrelative($payload);

        $this->assertTrue($rule->passes('', ''));
    }

    public function testPassesReturnsTrueWhenModeIsEAndTypeIsCOT()
    {
        $payload = [
            'id' => 1,
            'mode' => ModeTypeEnum::E->value,
            'sales_point_id' => 1,
            'type' => ReceiptTypeEnum::COT->value,
            'fceMiPYME' => false
        ];

        $rule = new ValidateCorrelative($payload);

        $this->assertTrue($rule->passes('', ''));
    }

    public function testPassesReturnsFalseWhenReceiptExists()
    {
        $payload = [
            'id' => 1,
            'mode' => ModeTypeEnum::E->value,
            'sales_point_id' => 1,
            'type' => ReceiptTypeEnum::FCA->value,
            'fceMiPYME' => false
        ];

        $receiptRepository =$this->mock(ReceiptRepository::class);
        $receiptRepository->shouldReceive('checkReceiptExistence')->andReturn(true);
        app()->instance(ReceiptRepository::class, $receiptRepository);

        $rule = new ValidateCorrelative($payload);

        $this->assertFalse($rule->passes('', ''));
    }

    public function testPassesReturnsTrueWhenReceiptDoesNotExist()
    {
        $payload = [
            'id' => 1,
            'mode' => ModeTypeEnum::E->value,
            'sales_point_id' => 1,
            'type' => ReceiptTypeEnum::FCA->value,
            'fceMiPYME' => false
        ];

        $receiptRepository = mock(ReceiptRepository::class);
        $receiptRepository->shouldReceive('checkReceiptExistence')->andReturn(false);
        app()->instance(ReceiptRepository::class, $receiptRepository);

        $rule = new ValidateCorrelative($payload);

        $this->assertTrue($rule->passes('', ''));
    }

    public function testMessageReturnsEmptyString()
    {
        $payload = [];
        $rule = new ValidateCorrelative($payload);

        $this->assertEmpty($rule->message());
    }
}