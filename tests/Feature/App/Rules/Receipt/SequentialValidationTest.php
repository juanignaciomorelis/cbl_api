<?php

namespace App\Rules\Receipt;

use App\Repositories\Mssql\ReceiptRepository;
use Mockery\MockInterface;
use Tests\TestCase;

class SequentialValidationTest extends TestCase
{
    public function testPassesReturnsTrueWhenDataKeyIsMissing()
    {
        $data = ['mode' => 'A', 'sales_point_id' => 1, 'type' => 'B'];
        $rule = new SequentialValidation($data);

        $this->assertTrue($rule->passes('attribute', 0));
    }

    public function testPassesReturnsFalseWhenDataKeyAreAllPresentAndValueIsZeroTypeIsNotCOTAndModeIsNotE()
    {
        $data = ['mode' => 'A', 'sales_point_id' => 1, 'type' => 'B', 'number' => 123, 'fceMiPYME' => 'test'];
        $this->mock(ReceiptRepository::class, function (MockInterface $mock) {
            $mock->shouldReceive('validateSequential')
                ->with( 0, 1, 123, 'B', 'test')
                ->once()
                ->andReturn(false);
        });

        $rule = new SequentialValidation($data);

        $this->assertFalse($rule->passes('attribute', 0));
    }

    public function testPassesReturnsTrueWhenValueIsNotZero()
    {
        $data = ['mode' => 'A', 'sales_point_id' => 1, 'type' => 'B', 'number' => 123, 'fceMiPYME' => 'test'];
        $rule = new SequentialValidation($data);

        $this->assertTrue($rule->passes('attribute', 1));
    }

    public function testPassesReturnsTrueWhenTypeIsCOT()
    {
        $data = ['mode' => 'A', 'sales_point_id' => 1, 'type' => 'COT', 'number' => 123, 'fceMiPYME' => 'test'];
        $rule = new SequentialValidation($data);

        $this->assertTrue($rule->passes('attribute', 0));

    }

    public function testPassesReturnsFalseWhenDataKeyAreSomeMissing()
    {
        $data = ['mode' => 'A', 'sales_point_id' => 1];
        $rule = new SequentialValidation($data);

        $this->assertTrue($rule->passes('attribute', 1));
    }

    public function testPassesReturnsTrueWhenModeIsE()
    {
        $data = ['mode' => 'E', 'sales_point_id' => 1, 'type' => 'B', 'number' => 123, 'fceMiPYME' => 'test'];
        $rule = new SequentialValidation($data);

        $this->assertTrue($rule->passes('attribute', 0));
    }

    public function testPassesCallsValidateSequential()
    {
        $data = ['mode' => 'A', 'sales_point_id' => 1, 'type' => 'FCA', 'number' => 123, 'fceMiPYME' => true];
        $this->mock(ReceiptRepository::class, function (MockInterface $mock) {
            $mock->shouldReceive('validateSequential')
                ->with( 0, 1, 123, 'FCA', true)
                ->once()
                ->andReturn(true);
        });

        $rule = new SequentialValidation($data);

        $this->assertTrue($rule->passes('attribute', 0));
    }
    public function testMessageReturnsEmptyStringByDefault()
    {
        $data = ['mode' => 'A', 'sales_point_id' => 1, 'type' => 'COT', 'number' => 123, 'fceMiPYME' => 'test'];
        $rule = new SequentialValidation($data);

        $this->assertSame('', $rule->message());
    }
}
