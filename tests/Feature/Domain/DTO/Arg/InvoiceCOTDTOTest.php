<?php

namespace Domain\DTO\Arg;

use App\Domain\DTO\Arg\InvoiceCOTDTO;
use App\Providers\Addons\Facades\JWTAuth;
use Tests\TestCase;

class InvoiceCOTDTOTest extends TestCase
{

    public function testConstructWithParameters()
    {
        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceCOTDTO($userId, $country);

        // Test user ID and country
        $this->assertEquals($userId, $dto->getPayload()['IDUsuario']);
    }

    public function testSetId()
    {
        $id = 10;

        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceCOTDTO($userId, $country);

        $dto->setId($id);
        $this->assertEquals($id, $dto->getPayload()['IDComprobante']);
    }

    public function testSetSalesPointID()
    {
        $salesPointId = 1234;

        // Prepare data
        JWTAuth::shouldReceive('guest')->andReturn(false);
        JWTAuth::shouldReceive('check')->andReturn(true);
        JWTAuth::shouldReceive('country')->andReturn('ar');
        JWTAuth::shouldReceive('id')->andReturn(1);
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceCOTDTO($userId, $country);

        //Call the method to be tested
        $dto->setSalesPointID($salesPointId);

        // Test Sales Point ID
        $this->assertEquals($salesPointId, $dto->getPayload()['IDPuntoVenta']);
    }

    public function testSetPersonId()
    {
        $personId = 1234;

        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceCOTDTO($userId, $country);

        $dto->setPersonId($personId);

        $this->assertEquals($personId, $dto->getPayload()['IDPersona']);
    }

    public function testSetRecipientType()
    {
        $recipientType = 'individual';

        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceCOTDTO($userId, $country);

        $dto->setRecipientType($recipientType);

        $this->assertEquals("INDIVIDUAL", $dto->getPayload()['TipoDestinatario']);
    }

    public function testSetDocumentNumber()
    {
        $documentNumber = '1233211231';

        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceCOTDTO($userId, $country);

        $dto->setDocumentNumber($documentNumber);

        $this->assertEquals($documentNumber, $dto->getPayload()['NumeroDocumento']);
    }

    public function testSetReceiptDate()
    {
        $receiptDate = '01/01/2021';

        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceCOTDTO($userId, $country);

        $dto->setReceiptDate($receiptDate);
        $this->assertEquals($receiptDate, $dto->getPayload()['FechaComprobante']->format('d/m/Y'));
    }

    public function testSetReceiptDateWhenDateFormatIsInvalid()
    {
        $receiptDate = '2021.01.01'; // Invalid date format, expected 'd/m/Y'

        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceCOTDTO($userId, $country);

        try {
            $dto->setReceiptDate($receiptDate);
        } catch (\Exception $e) {
            $this->assertStringContainsString('Invalid date format:', $e->getMessage());
        }
    }

    public function testSetExpirationDate()
    {
        $expirationDate = '01/01/2021';

        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceCOTDTO($userId, $country);

        $dto->setExpirationDate($expirationDate);
        $this->assertEquals($expirationDate, $dto->getPayload()['FechaVencimiento']->format('d/m/Y'));
    }

    public function testSetExpirationDateWhenDateFormatIsInvalid()
    {
        $expirationDate = '2021.01.01'; // Invalid date format, expected 'd/m/Y'

        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceCOTDTO($userId, $country);

        try {
            $dto->setReceiptDate($expirationDate);
        } catch (\Exception $e) {
            $this->assertStringContainsString('Invalid date format:', $e->getMessage());
        }
    }

    public function testSetTotalNetAmount()
    {
        $totalNetAmount = 500.50;

        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceCOTDTO($userId, $country);
        $dto->setTotalNetAmount($totalNetAmount);
        $this->assertEquals($totalNetAmount, $dto->getPayload()['ImporteTotalNeto']);
    }

    public function testSetTotalNetAmountWithNegativeAmount()
    {
        $totalNetAmount = -600.75;

        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceCOTDTO($userId, $country);
        $dto->setTotalNetAmount($totalNetAmount);
        $this->assertEquals($totalNetAmount, $dto->getPayload()['ImporteTotalNeto']);
    }

    public function testSetTotalGrossAmount()
    {
        $totalGrossAmount = 500.50;

        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceCOTDTO($userId, $country);
        $dto->setTotalGrossAmount($totalGrossAmount);
        $this->assertEquals($totalGrossAmount, $dto->getPayload()['ImporteTotalBruto']);
    }

    public function testSetTotalGrossAmountWithNegativeAmount()
    {
        $totalGrossAmount = -600.75;

        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceCOTDTO($userId, $country);
        $dto->setTotalGrossAmount($totalGrossAmount);
        $this->assertEquals($totalGrossAmount, $dto->getPayload()['ImporteTotalBruto']);
    }

    public function testSetSalesCondition()
    {
        $salesCondition = "Efectivo";

        // Prepare data
        $userId = 2;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceCOTDTO($userId, $country);
        $dto->setSalesCondition($salesCondition);
        $this->assertEquals($salesCondition, $dto->getPayload()['CondicionVenta']);
    }

    public function testSetSalesConditionIsEmpty()
    {
        $salesCondition = 'test';

        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceCOTDTO($userId, $country);
        $dto->setSalesCondition($salesCondition);
        $this->assertEmpty($dto->getPayload()['CondicionVenta']);
    }

    public function testSetNumber()
    {
        $number = '100';

        // Prepare data
        JWTAuth::shouldReceive('guest')->andReturn(false);
        JWTAuth::shouldReceive('check')->andReturn(true);
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceCOTDTO($userId, $country);
        $dto->setNumber($number);
        $this->assertEquals($number, $dto->getPayload()['Numero']);
    }

    public function testSetNumberWithGetsNextReceiptNumber()
    {
        JWTAuth::shouldReceive('guest')->andReturn(false);
        JWTAuth::shouldReceive('check')->andReturn(true);
        JWTAuth::shouldReceive('country')->andReturn('ar');
        JWTAuth::shouldReceive('id')->andReturn(20135);
        $userId = 20135;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceCOTDTO($userId, $country);
        $dto->setSalesPointID(26326);
        $this->assertEquals("00000140", $dto->getPayload()['Numero']);
    }

    public function testSetTypeConcept()
    {
        $typeConcept = 123;

        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceCOTDTO($userId, $country);

        $dto->setTypeConcept($typeConcept);

        $this->assertEquals($typeConcept, $dto->getPayload()['TipoConcepto']);
    }

    public function testSetHighDateWithValidDate()
    {
        $highDate = "2021-01-15";

        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceCOTDTO($userId, $country);
        $dto->setHighDate($highDate);
        $this->assertEquals($highDate, $dto->getPayload()['FechaAlta']->format('Y-m-d'));
    }

    public function testSetHighDateWithNullDate()
    {
        $highDate = null;

        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceCOTDTO($userId, $country);
        $dto->setHighDate($highDate);
        $this->assertNotNull($dto->getPayload()['FechaAlta']);
    }

    public function testSetHighDateWithInvalidDate()
    {
        $highDate = "invalid-date";

        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceCOTDTO($userId, $country);

        try {
            $dto->setHighDate($highDate);
        } catch (\Exception $e) {
            $this->assertStringContainsString('Invalid date format:', $e->getMessage());
        }
    }

    public function testSetSent()
    {
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceCOTDTO($userId, $country);

        $dto->setSent(true);

        $this->assertTrue($dto->getPayload()['Enviada']);
    }

    public function testSetBalance()
    {
        $balance = 55.50;

        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceCOTDTO($userId, $country);

        $dto->setBalance($balance);

        $this->assertEquals($balance, $dto->getPayload()['Saldo']);
    }

    public function testSetAmountNotRecorded()
    {
        $amountNotRecorded = 123.50;

        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceCOTDTO($userId, $country);

        $dto->setAmountNotRecorded($amountNotRecorded);

        $this->assertEquals($amountNotRecorded, $dto->getPayload()['ImporteNoGrabado']);
    }

    public function testSetVATPerception()
    {
        $VATPerception = 123.05;

        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceCOTDTO($userId, $country);

        $dto->setVATPerception($VATPerception);

        $this->assertEquals($VATPerception, $dto->getPayload()['PercepcionIVA']);
    }

    public function testSetPerceptionIIBB()
    {
        $perceptionIIBB = 123;

        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceCOTDTO($userId, $country);

        $dto->setPerceptionIIBB($perceptionIIBB);

        $this->assertEquals($perceptionIIBB, $dto->getPayload()['PercepcionIIBB']);
    }

    public function testSetSalesConditionID()
    {
        $salesConditionID = 1;

        // Prepare data
        $userId = 2;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceCOTDTO($userId, $country);
        $dto->setSalesConditionID($salesConditionID);
        $this->assertEquals($salesConditionID, $dto->getPayload()['IDCondicionVenta']);
    }

    public function testSetSalesConditionIDIsEmpty()
    {
        $salesConditionID = 2;

        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceCOTDTO($userId, $country);
        $dto->setSalesConditionID($salesConditionID);
        $this->assertEmpty($dto->getPayload()['IDCondicionVenta']);
    }

    public function testSetCurrencyId()
    {
        $currencyId = 2;

        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceCOTDTO($userId, $country);
        $dto->setCurrencyId($currencyId);
        $this->assertEquals($currencyId, $dto->getPayload()['IDMoneda']);
    }

    public function testSetExchangeRate()
    {
        $exchangeRate = 22.5;

        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceCOTDTO($userId, $country);
        $dto->setExchangeRate($exchangeRate);
        $this->assertEquals($exchangeRate, $dto->getPayload()['TipoCambio']);
    }

    public function testGetCommission()
    {
        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceCOTDTO($userId, $country);
        $dto->setAdditionalUserId(639);
        $dto->setCommission(22.09);
        $commission = $dto->getPayload()['Comision'];
        $this->assertNotNull($commission);
        $this->assertEquals(22.09, $commission);
    }

    public function testGetCommissionReturnsValueWhenSellerIDIsSet()
    {
        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceCOTDTO($userId, $country);
        $dto->setSellerID(55);
        $commission = $dto->getPayload()['Comision'];
        $this->assertNotNull($commission);
        $this->assertEquals(20, $commission);
    }

    public function testGetCommissionReturnsValueWhenAdditionalUserIdIsSet()
    {
        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceCOTDTO($userId, $country);
        $dto->setAdditionalUserId(639);
        $commission = $dto->getPayload()['Comision'];
        $this->assertNotNull($commission);
        $this->assertEquals(99.0, $commission);
    }
}
