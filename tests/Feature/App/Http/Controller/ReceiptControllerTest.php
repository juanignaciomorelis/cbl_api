<?php

namespace App\Http\Controller;

use App\Domain\DTO\Ar\InvoiceDTO;
use App\Models\CondicionesVenta;
use App\Models\Currency;
use App\Models\CurrencyBase;
use App\Models\Persona;
use App\Models\PuntosDeVenta;
use App\Models\Receipt;
use App\Models\Usuario;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\CurrencyRepository;
use Illuminate\Foundation\Testing\WithoutMiddleware;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class ReceiptControllerTest extends TestCase
{
    use WithoutMiddleware;

    public function setUp(): void
    {
        parent::setUp();

        JWTAuth::shouldReceive('country')->andReturn('ar');
        JWTAuth::shouldReceive('emailJwt')->andReturn('test@example.com');
        JWTAuth::shouldReceive('planEndDate')->andReturn(now());
        $user = new Usuario;
        $user->IDUsuario = 2;
        JWTAuth::shouldReceive('user')->andReturn($user);

        JWTAuth::partialMock()->shouldReceive('check')->andReturn(true);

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
        $this->mock(\App\Http\Services\ReceiptService::class, function ($mock) {
            $receipt = new Receipt;
            $receipt->IDComprobante = 1;
            $receipt->IDUsuario = 2;
            $receipt->Tipo = 'FCA';
            $receipt->Numero = '001-00000001';
            $receipt->TipoDestinatario = 1;
            $receipt->FechaComprobante = now();
            $receipt->FechaVencimiento = now();
            $receipt->Modo = 'E';
            $receipt->ImporteTotalNeto = 0.0;
            $receipt->ImporteTotalBruto = 0.0;
            $receipt->FechaAlta = now();
            $receipt->person()->associate(new Persona([
                'NombreFantasia' => 'Fantasy Name',
                'RazonSocial' => 'Social Reason',
                'TipoDocumento' => 'CUIT',
                'NroDocumento' => '20370430374',
                'Telefono' => '1234567890',
            ]));
            $receipt->salePoint()->associate(new PuntosDeVenta([
                'Punto' => 1,
            ]));
            $receipt->currency()->associate((new Currency)->currencybase()->associate(new CurrencyBase([
                'symbol' => 'ARS',
                'description' => 'Peso Argentino',
            ])));
            $receipt->saleCondition()->associate(new CondicionesVenta([
                'CobranzaAutomatica' => 1,
                'PorDefecto' => 1,
            ]));

            $mock->shouldReceive('getReceiptsById')
                ->with(1)
                ->once()
                ->andReturn($receipt);
        });

        $response = $this->get('api/receipt/1');
        $response->assertSuccessful();
    }

    public function testStore()
    {
        $this->mock(\App\Http\Services\ReceiptService::class, function ($mock) {
            $receipt = new Receipt;
            $receipt->IDComprobante = 1;
            $receipt->IDUsuario = 2;
            $receipt->Tipo = 'FCA';
            $receipt->Numero = '001-00000001';
            $receipt->TipoDestinatario = 1;
            $receipt->FechaComprobante = now();
            $receipt->FechaVencimiento = now();
            $receipt->Modo = 'E';
            $receipt->ImporteTotalNeto = 0.0;
            $receipt->ImporteTotalBruto = 0.0;
            $receipt->FechaAlta = now();
            $receipt->person()->associate(new Persona([
                'NombreFantasia' => 'Fantasy Name',
                'RazonSocial' => 'Social Reason',
                'TipoDocumento' => 'CUIT',
                'NroDocumento' => '20370430374',
                'Telefono' => '1234567890',
            ]));
            $receipt->salePoint()->associate(new PuntosDeVenta([
                'Punto' => 1,
            ]));
            $receipt->currency()->associate((new Currency)->currencybase()->associate(new CurrencyBase([
                'symbol' => 'ARS',
                'description' => 'Peso Argentino',
            ])));
            $receipt->saleCondition()->associate(new CondicionesVenta([
                'CobranzaAutomatica' => 1,
                'PorDefecto' => 1,
            ]));

            $this->mock(CurrencyRepository::class, function ($mock) {
                $mock->shouldReceive('isActiveCurrency')
                    ->once()
                    ->andReturn(true);
            });

            $mock->shouldReceive('createOrUpdateReceipt')
                ->once()
                ->with(
                    \Mockery::type(InvoiceDTO::class),
                    \Mockery::type(\App\Models\Usuario::class),
                    'test@example.com',
                    'ar',
                    \Mockery::type(\Carbon\Carbon::class),
                   null
                )
                ->andReturn($receipt);
        });

        $response = $this->postJson('api/receipt', [
            'sales_point_id' => 1,
            'type' => 'FCA',
            'recipient_type' => 1,
            'sales_condition' => 'Efectivo',
            'mode' => 'T',
            'receipt_date' => '01/01/2022',
            'expiration_date' => '02/01/2022',
            'number' => '001-00000001',
            'type_concept' => 1,
            'sent' => 1,
            'inventory_id' => 1,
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
            'items' => [
                [
                    'quantity' => 1,
                    'vat' => 13,
                    'unit_price' => 2000.00,
                    'concept' => 'Concepto 1',
                ]
            ],
            'taxes' => [
                [
                    'receipt_id' => 1,
                    'vat' => 0.2,
                    'tax_base' => 100,
                    'description' => 'test description',
                    'amount' => 123,
                    'type' => 1
                ]
            ],
            'person' => [
                'document_type' => 'CUIT',
                'document_number' => '20370430374',
            ],
        ]);

        $response->assertCreated();
    }

    public function testExport()
    {
        Excel::fake();
        $this->post('api/receipt/export');
        Excel::assertDownloaded('receipt.xlsx');
    }
}