<?php

namespace Domain\Strategy;

use App\Domain\DTO\Ar\InvoiceDTO;
use App\Domain\DTO\InvoiceDTOInterface;
use App\Domain\DTO\ReceiptHandler;
use App\Domain\DTO\VATCalculator;
use App\Domain\Strategy\ReceiptStrategyFactory;
use App\Models\CondicionesVenta;
use App\Models\Usuario;
use App\Repositories\Mssql\CondicionesVentaRepository;
use App\Repositories\Mssql\CurrencyRepository;
use App\Repositories\Mssql\InventariosRepository;
use App\Repositories\Mssql\PersonaRepository;
use App\Repositories\Mssql\ReceiptRepository;
use App\Repositories\Mssql\UsuarioAdicionalRepository;
use Tests\TestCase;

class ReceiptStrategyFactoryTest extends TestCase
{
    public function testCreateReturnsCorrectStrategyInstance()
    {
        $currencyRepository = $this->mock(CurrencyRepository::class);
        $receiptRepository = $this->mock(ReceiptRepository::class);
        $salesConditionRepository = $this->mock(CondicionesVentaRepository::class);
        $additionalUserRepository = $this->mock(UsuarioAdicionalRepository::class);
        $personRepository = $this->mock(PersonaRepository::class);
        $inventoryRepository = $this->mock(InventariosRepository::class);
        \Mockery::mock(ReceiptHandler::class, [
            'userId' => 1,
            'country' => 'ar',
            'receiptRepository' => $receiptRepository,
            'currencyRepository' => $currencyRepository,
            'usuarioAdicionalRepository' => $additionalUserRepository,
            'condicionesVentaRepository' => $salesConditionRepository,
            'inventariosRepository' => $inventoryRepository,
            'personaRepository' => $personRepository,
        ]);
        $this->mock(VATCalculator::class);
        $user = new Usuario(['IDUsuario' => 1]);
        $salesPointId = 1;
        $currencyId = 1;
        $country = 'ar';
        $email = 'test@example.com';
        $payload = $this->mockPayload(
            salesPointId: $salesPointId,
            salesConditionId: $salesPointId,
            currencyId: $currencyId,
            inventoryId: null,
            additionalUserId: null,
            commission: null,
        );

        $salesConditionRepository->shouldReceive('getCondition')
            ->with(1)
            ->once()
            ->andReturn(new CondicionesVenta(['IDCondicionVenta' => 1]));

        $personRepository->shouldReceive('getAdditionalUserId')
            ->with(456)
            ->once()
            ->andReturn(1);

        $currencyRepository->shouldReceive('isActiveCurrency')
            ->with(1, 1)
            ->once()
            ->andReturnTrue();

        $inventoryRepository->shouldReceive('getInventoryByUserAndDefault')
            ->with(1)
            ->once()
            ->andReturn(1);

        $additionalUserRepository->shouldReceive('getCommission')
            ->with(1)
            ->once()
            ->andReturn(2.0);

        $strategy = ReceiptStrategyFactory::create($user, $email, $country, now(), $payload);

        $this->assertInstanceOf(InvoiceDTOInterface::class, $strategy);
        $this->assertInstanceOf(InvoiceDTO::class, $strategy);
    }

    public function testCreateThrowsExceptionForInvalidCountry()
    {
        $user = new Usuario(['IDUsuario' => 1]);
        $country = 'invalidCountry';$email = 'test@example.com';

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Receipt strategy for country '{$country}' not found.");

        ReceiptStrategyFactory::create($user, $email, $country, now());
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
        $attributes = ['value2'],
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
        $channel = "posoffline",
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
            "channel" => $channel,
            "items" => $items,
            "taxes" => $taxes,
        ];
    }

}