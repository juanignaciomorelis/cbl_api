<?php
namespace Tests\Feature\App\Rules\Receipt;

use App\Models\Receipt;
use App\Repositories\Mssql\ReceiptRepository;
use App\Rules\Receipt\ValidateAssociatedReceiptIssuedE;
use Tests\TestCase;

class ValidateAssociatedReceiptIssuedETest extends TestCase
{
    public function testPassesMethodWithEmptyInvoice()
    {
        $rule = new ValidateAssociatedReceiptIssuedE([]);
        $this->assertTrue($rule->passes('attribute', 'value'));
    }

    public function testPassesMethodWithInvoiceWithoutCAE()
    {
        $receipt = new Receipt;
        $receipt->Modo = 'E';
        $receipt->FechaCAE = null;
        $this->mock(ReceiptRepository::class, function ($mock) use ($receipt) {
            $mock->shouldReceive('findReceiptByTypes')
                ->once()
                ->with(1, 1, 1, ['', ''])
                ->andReturn($receipt);
        });

        $rule = new ValidateAssociatedReceiptIssuedE([
            'person_id' => 1,
            'type' => 'FCA',
        ]);
        $this->assertFalse($rule->passes('attribute', 'FCA 0001-00000001'));
    }

    public function testPassesMethodWithInvoiceWithCAE()
    {
        $receipt = new Receipt;
        $receipt->Modo = 'E';
        $receipt->FechaCAE = '2021-01-01';
        $this->mock(ReceiptRepository::class, function ($mock) use ($receipt) {
            $mock->shouldReceive('findReceiptByTypes')
                ->once()
                ->with(1, 1, 1, ['', ''])
                ->andReturn($receipt);
        });

        $rule = new ValidateAssociatedReceiptIssuedE([
            'person_id' => 1,
            'type' => 'FCA',
        ]);
        $this->assertTrue($rule->passes('attribute', 'FCA 0001-00000001'));
    }
}