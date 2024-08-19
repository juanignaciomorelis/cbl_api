<?php

namespace Domain\Strategy\Ar;

use App\Domain\Strategy\Ar\ReceiptStrategy;
use Tests\TestCase;

class ReceiptStrategyTest extends TestCase
{
    public function testBuildReturnsCorrectPayload()
    {
        $userId = 56724;
        $country = 'ar';
        $strategy = new ReceiptStrategy($userId, $country);

        $payload = [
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
            'sales_condition_id' => 383043,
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
        ];

        $result = $strategy->build($payload);

        $this->assertIsArray($result);

        $this->assertEquals($userId, $result['IDUsuario']);
        $this->assertEquals($payload['sales_point_id'], $result['IDPuntoVenta']);
        $this->assertEquals($payload['person_id'], $result['IDPersona']);
        $this->assertEquals((string)$payload['recipient_type'], $result['TipoDestinatario']);
        $this->assertEquals($payload['document_type'], $result['TipoDocumento']);
        $this->assertEquals($payload['document_number'], $result['NroDocumento']);
        $this->assertEquals($payload['mode'], $result['Modo']);
        $this->assertEquals($payload['type'], $result['Tipo']);
        $this->assertInstanceOf(\Carbon\Carbon::class, $result['FechaComprobante']);
        $this->assertInstanceOf(\Carbon\Carbon::class, $result['FechaVencimiento']);
        $this->assertEquals(0.0, $result['ImporteTotalNeto']);
        $this->assertEquals(0.0, $result['ImporteTotalBruto']);
        $this->assertEquals($payload['sales_condition_id'], $result['IDCondicionVenta']);
        $this->assertEquals('1', $result['Numero']);
        $this->assertEquals($payload['type_concept'], $result['TipoConcepto']);
        $this->assertInstanceOf(\Illuminate\Support\Carbon::class, $result['FechaAlta']);
        $this->assertTrue($result['Enviada']);
        $this->assertEquals(0.0, $result['Saldo']);
        $this->assertEquals(0.0, $result['ImporteNoGrabado']);
        $this->assertEquals(0.0, $result['PercepcionIVA']);
        $this->assertEquals(0.0, $result['PercepcionIIBB']);
        $this->assertEquals($payload['currency_id'], $result['IDMoneda']);
        $this->assertEquals(1.0, $result['TipoDeCambio']);
        $this->assertEquals('', $result['Atributos']);
        $this->assertTrue($result['AplicaPercepcionRG5329']);
        $this->assertEquals(1, $result['IDInventario']);
    }
}