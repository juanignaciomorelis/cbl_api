<?php

namespace App\Rules\Receipt;

use App\Models\Receipt;
use App\Repositories\Mssql\ReceiptRepository;
use Tests\TestCase;

class CheckReceiptAttributesRuleTest extends TestCase
{
    public function testPassesSuccessWithMissingPayloadKeys(): void
    {
        $rule = new CheckReceiptAttributesRule([]);
        $this->assertTrue($rule->passes('test', '12345'));
    }

    public function testPassesSuccessWithPartialNullPayloadKeys(): void
    {
        $rule = new CheckReceiptAttributesRule(['type' => null, 'number' => '12345', 'person_id' => '1', 'sales_point_id' => '1', 'fceMiPyME' => '1']);
        $this->assertTrue($rule->passes('test', '12345'));
    }

    public function testPassesSuccessWhenReceiptOrReceiptAttributeIsEmpty(): void
    {
        $payload = ['type' => 'resibo', 'number' => '12345', 'person_id' => 1, 'sales_point_id' => 1, 'fceMiPyME' => 1];
        $rule = new CheckReceiptAttributesRule($payload);
        $receiptRepoMock = $this->mock(ReceiptRepository::class);
        $receiptRepoMock->shouldReceive('findExistingInvoice')->andReturn(new Receipt());

        $this->assertTrue($rule->passes('test', '12345'));
    }

    public function testPassesFailure(): void
    {
        $receipt = new Receipt();
        $receipt->Atributos = ['foo' => 'bar'];
        $payload = ['type' => 'FCA', 'number' => '12345', 'person_id' => 1, 'sales_point_id' => 1, 'fceMiPyME' => 1];
        $rule = new CheckReceiptAttributesRule($payload);
        $receiptRepoMock = $this->mock(ReceiptRepository::class);
        $receiptRepoMock->shouldReceive('findExistingInvoice')
            ->with('FCA', 12345, 1, 1)
            ->andReturn($receipt);

        $this->assertFalse($rule->passes('test', '12345'));
    }

    public function testMessageWhenPasses(): void
    {
        $rule = new CheckReceiptAttributesRule([]);
        $this->assertEquals('', $rule->message());
    }

    public function testMessageWhenFails(): void
    {
        $rule = new CheckReceiptAttributesRule(['type' => 'FCA', 'number' => '12345', 'person_id' => 1, 'sales_point_id' => 1, 'fceMiPyME' => 1]);
        $this->assertEquals('', $rule->message());
    }
}
