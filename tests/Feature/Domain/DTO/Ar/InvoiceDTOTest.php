<?php

namespace Domain\DTO\Ar;

use App\Domain\DTO\Ar\InvoiceDTO;
use App\Models\Currency;
use Tests\TestCase;

class InvoiceDTOTest extends TestCase
{
    public function testConstructWithParameters()
    {
        // Prepare data
        $userId = 56724;
        $email = 'test@example.com';

        // Call the constructor with parameters
        $dto = new InvoiceDTO(
            userId: $userId,
            email: $email,
            country: 'ar',
            payload: $this->mockPayload(
                salesConditionId: 383043,
                currencyId: 53571,
            )
        );

        // Test user ID and country
        $dtoArray = $dto->toArray();

        $this->assertEquals($userId, $dtoArray['IDUsuario']);
        $this->assertEquals(5, $dtoArray['IDPuntoVenta']);
        $this->assertEquals(456, $dtoArray['IDPersona']);
        $this->assertEquals("INDIVIDUAL", $dtoArray['TipoDestinatario']);
        $this->assertEquals("DNI", $dtoArray['TipoDocumento']);
        $this->assertEquals("12345678", $dtoArray['NroDocumento']);
        $this->assertEquals("O", $dtoArray['Modo']);
        $this->assertEquals("FCA", $dtoArray['Tipo']);
        $this->assertEquals("2024-08-23", $dtoArray['FechaComprobante']->toDateString());
        $this->assertEquals("2024-09-23", $dtoArray['FechaVencimiento']->toDateString());
        $this->assertEquals(1500.50, $dtoArray['ImporteTotalNeto']);
        $this->assertEquals(1815.60, $dtoArray['ImporteTotalBruto']);
        $this->assertEquals("Efectivo", $dtoArray['CondicionVenta']);
        $this->assertEquals("0", $dtoArray['Numero']);
        $this->assertEquals(1, $dtoArray['TipoConcepto']);
        $this->assertEquals("2024-08-23", $dtoArray['FechaAlta']->toDateString());
        $this->assertTrue($dtoArray['Enviada']);
        $this->assertEquals(0.0, $dtoArray['Saldo']);
        $this->assertEquals(0.0, $dtoArray['ImporteNoGrabado']);
        $this->assertEquals(0.0, $dtoArray['PercepcionIVA']);
        $this->assertEquals(0.0, $dtoArray['PercepcionIIBB']);
        $this->assertEquals(383043, $dtoArray['IDCondicionVenta']);
        $this->assertEquals(53571, $dtoArray['IDMoneda']);
        $this->assertEquals(1.0, $dtoArray['TipoDeCambio']);
        $this->assertEquals('value2', $dtoArray['Atributos']);
        $this->assertFalse($dtoArray['AplicaPercepcionRG5329']);
        $this->assertEquals("12345678901234", $dtoArray['CAE']);
        $this->assertEquals("2024-08-25", $dtoArray['FechaCAE']->toDateString());
        $this->assertEquals("2024-08-23", $dtoArray['FechaProceso']->toDateString());
        $this->assertEquals("2024-08-24", $dtoArray['FechaEnvio']->toDateString());
        $this->assertEquals("2024-08-24", $dtoArray['FechaRecepcion']->toDateString());
        $this->assertEquals("Pago realizado en efectivo", $dtoArray['Observaciones']);
        $this->assertEquals(10, $dtoArray['IDJurisdiccion']);
        $this->assertEquals($email, $dtoArray['UsuarioAlta']);
        $this->assertEquals(5678, $dtoArray['IDIntegracionVenta']);
        $this->assertEquals(7890, $dtoArray['IDIntegracion']);
        $this->assertEquals(1, $dtoArray['IDInventario']);
        $this->assertEquals(1, $dtoArray['NroRemito']);
        $this->assertEquals(1, $dtoArray['NroOrdenCompra']);
        $this->assertEquals(111, $dtoArray['IDUsuarioAdicional']);
        $this->assertEquals(5.5, $dtoArray['Comision']);
        $this->assertEquals(222, $dtoArray['IDOrdenVenta']);
        $this->assertEquals("2024-08-01", $dtoArray['FechaServicioDesde']->toDateString());
        $this->assertEquals("2024-08-31", $dtoArray['FechaServicioHasta']->toDateString());
        $this->assertEquals("EXT-123456", $dtoArray['ReferenciaExterna']);
        $this->assertEquals(4, $dtoArray['IDOrigenPOS']);
        $this->assertEquals("2024-08-23", $dtoArray['FechaModificacion']->toDateString());
        $this->assertEquals(789, $dtoArray['IDVendedor']);
        $this->assertEquals(0.0, $dtoArray['PercepcionIVARG53293']);
        $this->assertEquals(0.0, $dtoArray['PercepcionIVARG532915']);
        $this->assertEquals("Sin observaciones", $dtoArray['ObservacionesAFIP']);
    }

    public function testSubtotal()
    {
        $userId = 56724;
        $email = 'test@example.com';

        // Call the constructor with parameters
        $dto = new InvoiceDTO(
            userId: $userId,
            email: $email,
            country: 'ar',
            payload: $this->mockPayload(
                salesConditionId: 383043,
                currencyId: 53571,
                items: [
                    [
                        'quantity' => 1,
                        'vat' => 13,
                        'unit_price' => 2000.00,
                    ],
                    [
                        'quantity' => 2,
                        'vat' => 21,
                        'unit_price' => 3000.00,
                    ],
                ],
            )
        );

        $this->assertEquals(8000.00, $dto->getSubtotal());
    }

    public function testSubtotalWithVAT()
    {
        $userId = 56724;
        $email = 'test@example.com';

        // Call the constructor with parameters
        $dto = new InvoiceDTO(
            userId: $userId,
            email: $email,
            country: 'ar',
            payload: $this->mockPayload(
                VATPerception: 12.00,
                perceptionIIBB: 11.00,
                salesConditionId: 383043,
                currencyId: 53571,
                items: [
                    [
                        'quantity' => 1,
                        'vat' => 13,
                        'unit_price' => 2000.00,
                    ],
                    [
                        'quantity' => 2,
                        'vat' => 21,
                        'unit_price' => 3000.00,
                    ],
                ],
            )
        );

        $this->assertEquals(9520.00, $dto->getSubTotalWithVAT());
    }

    public function testTotal()
    {
        $userId = 56724;
        $email = 'test@example.com';

        // Call the constructor with parameters
        $dto = new InvoiceDTO(
            userId: $userId,
            email: $email,
            country: 'ar',
            payload: $this->mockPayload(
                VATPerception: 12.00,
                perceptionIIBB: 11.00,
                salesConditionId: 383043,
                currencyId: 53571,
                items: [
                    [
                        'quantity' => 1,
                        'vat' => 13,
                        'unit_price' => 2000.00,
                    ],
                    [
                        'quantity' => 2,
                        'vat' => 21,
                        'unit_price' => 3000.00,
                    ],
                ],
            )
        );

        $this->assertEquals(11360.00, $dto->getTotal());
    }

    public function testVAT()
    {
        $userId = 56724;
        $email = 'test@example.com';

        // Call the constructor with parameters
        $dto = new InvoiceDTO(
            userId: $userId,
            email: $email,
            country: 'ar',
            payload: $this->mockPayload(
                VATPerception: 12.00,
                perceptionIIBB: 11.00,
                salesConditionId: 383043,
                currencyId: 53571,
                items: [
                    [
                        'quantity' => 1,
                        'vat' => 13,
                        'unit_price' => 2000.00,
                    ],
                    [
                        'quantity' => 2,
                        'vat' => 21,
                        'unit_price' => 3000.00,
                    ],
                ],
            )
        );

        $this->assertEquals(1520.0, $dto->getVAT());
    }

    public function testCurrency()
    {
        $userId = 56724;
        $email = 'test@example.com';
        $currencyId = 53571;

        // Call the constructor with parameters
        $dto = new InvoiceDTO(
            userId: $userId,
            email: $email,
            country: 'ar',
            payload: $this->mockPayload(
                VATPerception: 12.00,
                perceptionIIBB: 11.00,
                salesConditionId: 383043,
                currencyId: $currencyId,
                items: [
                    [
                        'quantity' => 1,
                        'vat' => 13,
                        'unit_price' => 2000.00,
                    ],
                    [
                        'quantity' => 2,
                        'vat' => 21,
                        'unit_price' => 3000.00,
                    ],
                ],
            )
        );

        $this->assertInstanceOf(Currency::class, $dto->getCurrency());
        $this->assertEquals($currencyId, $dto->getCurrency()->IDMoneda);
    }

    public function testPerceptionIIBB()
    {
        $userId = 56724;
        $email = 'test@example.com';

        // Call the constructor with parameters
        $dto = new InvoiceDTO(
            userId: $userId,
            email: $email,
            country: 'ar',
            payload: $this->mockPayload(
                VATPerception: 12.00,
                perceptionIIBB: 11.00,
                salesConditionId: 383043,
                currencyId: 53571,
                items: [
                    [
                        'quantity' => 1,
                        'vat' => 13,
                        'unit_price' => 2000.00,
                    ],
                    [
                        'quantity' => 2,
                        'vat' => 21,
                        'unit_price' => 3000.00,
                    ],
                ],
            )
        );

        $this->assertEquals(880.00, $dto->getPerceptionIIBB());
    }

    public function testVATPerception()
    {
        $userId = 56724;
        $email = 'test@example.com';

        // Call the constructor with parameters
        $dto = new InvoiceDTO(
            userId: $userId,
            email: $email,
            country: 'ar',
            payload: $this->mockPayload(
                VATPerception: 12.00,
                perceptionIIBB: 11.00,
                salesConditionId: 383043,
                currencyId: 53571,
                items: [
                    [
                        'quantity' => 1,
                        'vat' => 13,
                        'unit_price' => 2000.00,
                    ],
                    [
                        'quantity' => 2,
                        'vat' => 21,
                        'unit_price' => 3000.00,
                    ],
                ],
            )
        );

        $this->assertEquals(960.00, $dto->getVATPerception());
    }

    public function testPerceptionIvaRG5329_3()
    {
        $userId = 56724;
        $email = 'test@example.com';

        // Call the constructor with parameters
        $dto = new InvoiceDTO(
            userId: $userId,
            email: $email,
            country: 'ar',
            payload: $this->mockPayload(
                VATPerception: 12.00,
                perceptionIIBB: 11.00,
                salesConditionId: 383043,
                currencyId: 53571,
                applyPerceptionRG5329: true,
                items: [
                    [
                        'concept_id' => 1,
                        'quantity' => 1,
                        'vat' => 13,
                        'unit_price' => 2000.00,
                    ],
                    [
                        'concept_id' => 1,
                        'quantity' => 2,
                        'vat' => 21,
                        'unit_price' => 3000.00,
                    ],
                ],
            )
        );

        $this->assertEquals(180.00, $dto->getPerceptionIvaRG5329_3());
    }

    public function testPerceptionIvaRG5329_15()
    {
        $userId = 56724;
        $email = 'test@example.com';

        // Call the constructor with parameters
        $dto = new InvoiceDTO(
            userId: $userId,
            email: $email,
            country: 'ar',
            payload: $this->mockPayload(
                VATPerception: 12.00,
                perceptionIIBB: 11.00,
                salesConditionId: 383043,
                currencyId: 53571,
                applyPerceptionRG5329: true,
                items: [
                    [
                        'concept_id' => 1,
                        'quantity' => 1,
                        'vat' => 13,
                        'unit_price' => 2000.00,
                    ],
                    [
                        'concept_id' => 1,
                        'quantity' => 2,
                        'vat' => 10.5,
                        'unit_price' => 3000.00,
                    ],
                ],
            )
        );

        $this->assertEquals(90.00, $dto->getPerceptionIvaRG5329_15());
    }

    public function mockPayload(
        $userId = 123,
        $salesPointId = 5,
        $personId = 456,
        $recipientType = "individual",
        $documentType = "DNI",
        $documentNumber = "12345678",
        $mode = 'O',
        $type = 'FCA',
        $receiptDate = "23/08/2024",
        $expirationDate = "23/09/2024",
        $totalNetAmount = 1500.50,
        $totalGrossAmount = 1815.60,
        $salesCondition = "contado",
        $number = "001-00001234",
        $typeConcept = 1,
        $highDate = "23/08/2024",
        $sent = true,
        $balance = 0.0,
        $amountNotRecorded = 0.0,
        $VATPerception = 0.0,
        $perceptionIIBB = 0.0,
        $salesConditionId = 1,
        $currencyId = 2,
        $exchangeRate = 365.25,
        $attributes = 'value2',
        $applyPerceptionRG5329 = false,
        $cae = "12345678901234",
        $CAEDate = "25/08/2024",
        $error = null,
        $processDate = "23/08/2024",
        $sendDate = "24/08/2024",
        $shippingError = null,
        $receivedDate = "24/08/2024",
        $observations = "Pago realizado en efectivo",
        $jurisdictionId = 10,
        $userHigh = "admin",
        $userModify = "admin",
        $saleIntegrationId = 5678,
        $integrationId = 7890,
        $inventoryId = 3,
        $remittanceNumber = 1,
        $purchaseOrderNumber = 1,
        $additionalUserId = 111,
        $commission = 5.5,
        $salesOrderId = 222,
        $associatedReceiptId = 333,
        $dateServiceSince = "01/08/2024",
        $dateServiceTo = "31/08/2024",
        $externalRef = "EXT-123456",
        $posOriginId = 4,
        $modificationDate = "22/08/2024",
        $sellerId = 789,
        $VATPerceptionRG53293 = 0.0,
        $VATPerceptionRG532915 = 0.0,
        $afipObservations = "Sin observaciones",
        $items = [],
        $taxes = [],
    ) {
        return [
            "user_id" => $userId,
            "sales_point_id" => $salesPointId,
            "person_id" => $personId,
            "recipient_type" => $recipientType,
            "document_type" => $documentType,
            "document_number" => $documentNumber,
            "mode" => $mode,
            "type" => $type,
            "receipt_date" => $receiptDate,
            "expiration_date" => $expirationDate,
            "total_net_amount" => $totalNetAmount,
            "total_gross_amount" => $totalGrossAmount,
            "sales_condition" => $salesCondition,
            "number" => $number,
            "type_concept" => $typeConcept,
            "high_date" => $highDate,
            "sent" => $sent,
            "balance" => $balance,
            "amount_not_recorded" => $amountNotRecorded,
            "vat_perception" => $VATPerception,
            "perception_iibb" => $perceptionIIBB,
            "sales_condition_id" => $salesConditionId,
            "currency_id" => $currencyId,
            "exchange_rate" => $exchangeRate,
            "attributes" => $attributes,
            "apply_perception_rg5329" => $applyPerceptionRG5329,
            "cae" => $cae,
            "cae_date" => $CAEDate,
            "error" => $error,
            "process_date" => $processDate,
            "send_date" => $sendDate,
            "shipping_error" => $shippingError,
            "received_date" => $receivedDate,
            "observations" => $observations,
            "jurisdiction_id" => $jurisdictionId,
            "user_high" => $userHigh,
            "user_modify" => $userModify,
            "sale_integration_id" => $saleIntegrationId,
            "integration_id" => $integrationId,
            "inventory_id" => $inventoryId,
            "remittance_number" => $remittanceNumber,
            "purchase_order_number" => $purchaseOrderNumber,
            "additional_user_id" => $additionalUserId,
            "commission" => $commission,
            "sales_order_id" => $salesOrderId,
            "associated_receipt_id" => $associatedReceiptId,
            "date_service_since" => $dateServiceSince,
            "date_service_to" => $dateServiceTo,
            "external_ref" => $externalRef,
            "pos_origin_id" => $posOriginId,
            "modification_date" => $modificationDate,
            "seller_id" => $sellerId,
            "vat_perception_rg53293" => $VATPerceptionRG53293,
            "vat_perception_rg532915" => $VATPerceptionRG532915,
            "afip_observations" => $afipObservations,
            "items" => $items,
            "taxes" => $taxes,
        ];
    }
}
