<?php
namespace Tests\Feature\App\Rules\Receipt;

use App\Models\Receipt;
use App\Repositories\Mssql\ReceiptRepository;
use App\Rules\Receipt\ValidateAssociatedReceiptIssued;
use Tests\TestCase;

class ValidateAssociatedReceiptIssuedTest extends TestCase
{

    public function testPassesTrue()
    {
        $this->mock(ReceiptRepository::class, function ($mock) {
            $mock->shouldReceive('findReceiptByTypes')
                ->once()
                ->with(1, 1, 1, ['', ''])
                ->andReturn(new Receipt);
        });
        $rule = new ValidateAssociatedReceiptIssued([
            'person_id' => 1,
            'type' => 'FCA',
        ]);
        $this->assertTrue($rule->passes('attribute', 'FCA 0001-00000001'));
    }

    public function testPassesFalse()
    {
        $this->mock(ReceiptRepository::class, function ($mock) {
            $mock->shouldReceive('findReceiptByTypes')
                ->once()
                ->with(1, 1, 1, ['', ''])
                ->andReturn(null);
        });
        $rule = new ValidateAssociatedReceiptIssued([
            'person_id' => 1,
            'type' => 'FCA',
        ]);
        $this->assertFalse($rule->passes('attribute', 'FCA 0001-00000001'));
    }
}
