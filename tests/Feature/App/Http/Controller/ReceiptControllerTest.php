<?php

namespace App\Http\Controller;

use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Foundation\Testing\WithoutMiddleware;
use Tests\TestCase;

class ReceiptControllerTest extends TestCase
{
    use WithoutMiddleware;

    public function setUp(): void
    {
        parent::setUp();

        JWTAuth::shouldReceive('id')->andReturn(2);
        JWTAuth::shouldReceive('country')->andReturn('ar');

        JWTAuth::partialMock()->shouldReceive('check')->andReturn(true);

        JWTAuth::shouldReceive('user')
            ->andReturn((object) ['id' => 2]);

        // Mock the Gate facade
        \Gate::shouldReceive('forUser')
            ->with(JWTAuth::user())
            ->andReturnSelf();

        \Gate::shouldReceive('allows')
            ->with('check-permissions', [2, [35, 36, 37]])
            ->andReturn(true);
    }

    public function testIndex()
    {
        $response = $this->get('api/receipt');
        $response->assertSuccessful();
    }

    public function testShow()
    {
        $response = $this->get('api/receipt/1');
        $response->assertSuccessful();
    }

    public function testStore()
    {
        $response = $this->postJson('api/receipt', [
            'sales_point_id' => 1,
            'type' => 'FCA',
            'recipient_type' => 1,
            'document_type' => 'CUIT',
            'document_number' => '1234567890',
            'mode' => 'E',
            'receipt_date' => '01/01/2022',
            'expiration_date' => '02/01/2022',
            'number' => '001-00000001',
            'type_concept' => 1,
            'sent' => 1,
            'amount_not_recorded' => number_format(0.0, 2, '.', ''),
            'total_net_amount' => number_format(0.0, 2, '.', ''),
            'total_gross_amount' => number_format(0.0, 2, '.', ''),
            'balance' => number_format(0.0, 2, '.', ''),
            'vat_perception' => number_format(0.0, 2, '.', ''),
            'perception_iibb' => number_format(0.0, 2, '.', ''),
            'currency_id' => 1,
            'exchange_rate' => number_format(1.0, 2, '.', ''),
            'apply_perception_rg5329' => true,
            'person_id' => 2,
            'fceMiPYME' => 1,
            'items' => [],
            'taxes' => []
        ]);

        $response->assertCreated();
    }

}