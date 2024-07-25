<?php

namespace Domain\DTO\Arg;

use App\Domain\DTO\Arg\CreditNoteNCTDTO;
use App\Providers\Addons\Facades\JWTAuth;
use Tests\TestCase;

class CreditNoteNCTDTOTest extends TestCase
{
    /**
     * Testing InvoiceFCADTO::__construct() method.
     *
     * @return void
     * @throws \Throwable
     */
    public function testConstruct()
    {
        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Simulate calling JWTAuth::id()
        JWTAuth::shouldReceive('id')->andReturn($userId);

        // Simulate calling JWTAuth::country()
        JWTAuth::shouldReceive('country')->andReturn($country);

        // Call the constructor
        $dto = new CreditNoteNCTDTO(null, null);

        // Test user ID
        $this->assertEquals($userId, $dto->getPayload()['IDUsuario']);
    }

    public function testConstructWithParameters()
    {
        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new CreditNoteNCTDTO($userId, $country);

        // Test user ID and country
        $this->assertEquals($userId, $dto->getPayload()['IDUsuario']);
    }

    public function testSetId()
    {
        $id = 10;

        // Simulate calling JWTAuth::id()
        JWTAuth::shouldReceive('id')->andReturn(1);

        // Simulate calling JWTAuth::country()
        JWTAuth::shouldReceive('country')->andReturn("ar");

        $dto = new CreditNoteNCTDTO(null, null);

        $dto->setId($id);
        $this->assertEquals($id, $dto->getPayload()['IDComprobante']);
    }

    public function testSetSalesPointID()
    {
        $salesPointId = 1234;

        // Prepare data
        JWTAuth::shouldReceive('guest')->andReturn(false);
        JWTAuth::shouldReceive('check')->andReturn(true);
        JWTAuth::shouldReceive('id')->andReturn(1);
        JWTAuth::shouldReceive('country')->andReturn('ar');

        // Call the constructor
        $dto = new CreditNoteNCTDTO(null, null);

        //Call the method to be tested
        $dto->setSalesPointID($salesPointId);

        // Test Sales Point ID
        $this->assertEquals($salesPointId, $dto->getPayload()['IDPuntoVenta']);
    }

    public function testSetPersonId()
    {
        // Prepare data
        JWTAuth::shouldReceive('id')->andReturn(1);
        JWTAuth::shouldReceive('country')->andReturn('ar');
        $personId = 1234;

        $dto = new CreditNoteNCTDTO(null, null);

        $dto->setPersonId($personId);

        $this->assertEquals($personId, $dto->getPayload()['IDPersona']);
    }

    public function testSetRecipientType()
    {
        // Prepare data
        JWTAuth::shouldReceive('id')->andReturn(1);
        JWTAuth::shouldReceive('country')->andReturn('ar');
        $recipientType = 'individual';

        $dto = new CreditNoteNCTDTO(null, null);

        $dto->setRecipientType($recipientType);

        $this->assertEquals("INDIVIDUAL", $dto->getPayload()['TipoDestinatario']);
    }

    public function testSetDocumentNumber()
    {
        // Prepare data
        JWTAuth::shouldReceive('id')->andReturn(1);
        JWTAuth::shouldReceive('country')->andReturn('ar');
        $documentNumber = '1233211231';

        $dto = new CreditNoteNCTDTO(null, null);

        $dto->setDocumentNumber($documentNumber);

        $this->assertEquals($documentNumber, $dto->getPayload()['NumeroDocumento']);
    }

    public function testSetReceiptDate()
    {
        $receiptDate = '01/01/2021';
        JWTAuth::shouldReceive('id')->andReturn(1);
        JWTAuth::shouldReceive('country')->andReturn('ar');

        $dto = new CreditNoteNCTDTO(null, null);

        $dto->setReceiptDate($receiptDate);
        $this->assertEquals($receiptDate, $dto->getPayload()['FechaComprobante']->format('d/m/Y'));
    }

    public function testSetReceiptDateWhenDateFormatIsInvalid()
    {
        $receiptDate = '2021.01.01'; // Invalid date format, expected 'd/m/Y'
        JWTAuth::shouldReceive('id')->andReturn(1);
        JWTAuth::shouldReceive('country')->andReturn('ar');

        $dto = new CreditNoteNCTDTO(null, null);

        try {
            $dto->setReceiptDate($receiptDate);
        } catch (\Exception $e) {
            $this->assertStringContainsString('Invalid date format:', $e->getMessage());
        }
    }

    public function testSetExpirationDate()
    {
        $expirationDate = '01/01/2021';
        JWTAuth::shouldReceive('id')->andReturn(1);
        JWTAuth::shouldReceive('country')->andReturn('ar');

        $dto = new CreditNoteNCTDTO(null, null);

        $dto->setExpirationDate($expirationDate);
        $this->assertEquals($expirationDate, $dto->getPayload()['FechaVencimiento']->format('d/m/Y'));
    }

    public function testSetExpirationDateWhenDateFormatIsInvalid()
    {
        $expirationDate = '2021.01.01'; // Invalid date format, expected 'd/m/Y'
        JWTAuth::shouldReceive('id')->andReturn(1);
        JWTAuth::shouldReceive('country')->andReturn('ar');

        $dto = new CreditNoteNCTDTO(null, null);

        try {
            $dto->setReceiptDate($expirationDate);
        } catch (\Exception $e) {
            $this->assertStringContainsString('Invalid date format:', $e->getMessage());
        }
    }

    public function testSetTotalNetAmount()
    {
        // Prepare data
        $totalNetAmount = 500.50;
        JWTAuth::shouldReceive('id')->andReturn(1);
        JWTAuth::shouldReceive('country')->andReturn('ar');

        $dto = new CreditNoteNCTDTO(null, null);
        $dto->setTotalNetAmount($totalNetAmount);
        $this->assertEquals($totalNetAmount, $dto->getPayload()['ImporteTotalNeto']);
    }

    public function testSetTotalNetAmountWithNegativeAmount()
    {
        // Prepare data
        $totalNetAmount = -600.75;
        JWTAuth::shouldReceive('id')->andReturn(1);
        JWTAuth::shouldReceive('country')->andReturn('ar');

        $dto = new CreditNoteNCTDTO(null, null);
        $dto->setTotalNetAmount($totalNetAmount);
        $this->assertEquals($totalNetAmount, $dto->getPayload()['ImporteTotalNeto']);
    }

    public function testSetTotalGrossAmount()
    {
        // Prepare data
        $totalGrossAmount = 500.50;
        JWTAuth::shouldReceive('id')->andReturn(1);
        JWTAuth::shouldReceive('country')->andReturn('ar');

        $dto = new CreditNoteNCTDTO(null, null);
        $dto->setTotalGrossAmount($totalGrossAmount);
        $this->assertEquals($totalGrossAmount, $dto->getPayload()['ImporteTotalBruto']);
    }

    public function testSetTotalGrossAmountWithNegativeAmount()
    {
        // Prepare data
        $totalGrossAmount = -600.75;
        JWTAuth::shouldReceive('id')->andReturn(1);
        JWTAuth::shouldReceive('country')->andReturn('ar');

        $dto = new CreditNoteNCTDTO(null, null);
        $dto->setTotalGrossAmount($totalGrossAmount);
        $this->assertEquals($totalGrossAmount, $dto->getPayload()['ImporteTotalBruto']);
    }

    public function testSetSalesCondition()
    {
        // Prepare data
        $salesCondition = "Efectivo";
        JWTAuth::shouldReceive('id')->andReturn(2);
        JWTAuth::shouldReceive('country')->andReturn('ar');

        $dto = new CreditNoteNCTDTO(null, null);
        $dto->setSalesCondition($salesCondition);
        $this->assertEquals($salesCondition, $dto->getPayload()['CondicionVenta']);
    }

    public function testSetSalesConditionIsEmpty()
    {
        // Prepare data
        $salesCondition = 'test';
        JWTAuth::shouldReceive('id')->andReturn(1);
        JWTAuth::shouldReceive('country')->andReturn('ar');

        $dto = new CreditNoteNCTDTO(null, null);
        $dto->setSalesCondition($salesCondition);
        $this->assertEmpty($dto->getPayload()['CondicionVenta']);
    }

    public function testSetNumber()
    {
        // Prepare data
        $number = '100';
        JWTAuth::shouldReceive('guest')->andReturn(false);
        JWTAuth::shouldReceive('check')->andReturn(true);
        JWTAuth::shouldReceive('id')->andReturn(1);
        JWTAuth::shouldReceive('country')->andReturn('ar');

        $dto = new CreditNoteNCTDTO(null, null);
        $dto->setNumber($number);
        $this->assertEquals($number, $dto->getPayload()['Numero']);
    }

    public function testSetNumberWithGetsNextReceiptNumber()
    {
        JWTAuth::shouldReceive('guest')->andReturn(false);
        JWTAuth::shouldReceive('check')->andReturn(true);
        JWTAuth::shouldReceive('id')->andReturn(20135);
        JWTAuth::shouldReceive('country')->andReturn('ar');

        $dto = new CreditNoteNCTDTO(null, null);
        $dto->setSalesPointID(26326);
        $this->assertEquals("00000073", $dto->getPayload()['Numero']);
    }

    public function testSetTypeConcept()
    {
        JWTAuth::shouldReceive('id')->andReturn(1);
        JWTAuth::shouldReceive('country')->andReturn('ar');
        $typeConcept = 123;

        $dto = new CreditNoteNCTDTO(null, null);

        $dto->setTypeConcept($typeConcept);

        $this->assertEquals($typeConcept, $dto->getPayload()['TipoConcepto']);
    }

    public function testSetHighDateWithValidDate()
    {
        $highDate = "2021-01-15";
        JWTAuth::shouldReceive('id')->andReturn(1);
        JWTAuth::shouldReceive('country')->andReturn('ar');

        $dto = new CreditNoteNCTDTO(null, null);
        $dto->setHighDate($highDate);
        $this->assertEquals($highDate, $dto->getPayload()['FechaAlta']->format('Y-m-d'));
    }

    public function testSetHighDateWithNullDate()
    {
        $highDate = null;
        JWTAuth::shouldReceive('id')->andReturn(1);
        JWTAuth::shouldReceive('country')->andReturn('ar');

        $dto = new CreditNoteNCTDTO(null, null);
        $dto->setHighDate($highDate);
        $this->assertNotNull($dto->getPayload()['FechaAlta']);
    }

    public function testSetHighDateWithInvalidDate()
    {
        $highDate = "invalid-date";
        JWTAuth::shouldReceive('id')->andReturn(1);
        JWTAuth::shouldReceive('country')->andReturn('ar');

        $dto = new CreditNoteNCTDTO(null, null);

        try {
            $dto->setHighDate($highDate);
        } catch (\Exception $e) {
            $this->assertStringContainsString('Invalid date format:', $e->getMessage());
        }
    }

    public function testSetSent()
    {
        JWTAuth::shouldReceive('id')->andReturn(1);
        JWTAuth::shouldReceive('country')->andReturn('ar');

        $dto = new CreditNoteNCTDTO(null, null);

        $dto->setSent(true);

        $this->assertTrue($dto->getPayload()['Enviada']);
    }

    public function testSetBalance()
    {
        JWTAuth::shouldReceive('id')->andReturn(1);
        JWTAuth::shouldReceive('country')->andReturn('ar');
        $balance = 55.50;

        $dto = new CreditNoteNCTDTO(null, null);

        $dto->setBalance($balance);

        $this->assertEquals($balance, $dto->getPayload()['Saldo']);
    }

    public function testSetAmountNotRecorded()
    {
        JWTAuth::shouldReceive('id')->andReturn(1);
        JWTAuth::shouldReceive('country')->andReturn('ar');
        $amountNotRecorded = 123.50;

        $dto = new CreditNoteNCTDTO(null, null);

        $dto->setAmountNotRecorded($amountNotRecorded);

        $this->assertEquals($amountNotRecorded, $dto->getPayload()['ImporteNoGrabado']);
    }

    public function testSetVATPerception()
    {
        JWTAuth::shouldReceive('id')->andReturn(1);
        JWTAuth::shouldReceive('country')->andReturn('ar');
        $VATPerception = 123.05;

        $dto = new CreditNoteNCTDTO(null, null);

        $dto->setVATPerception($VATPerception);

        $this->assertEquals($VATPerception, $dto->getPayload()['PercepcionIVA']);
    }

    public function testSetPerceptionIIBB()
    {
        JWTAuth::shouldReceive('id')->andReturn(1);
        JWTAuth::shouldReceive('country')->andReturn('ar');
        $perceptionIIBB = 123;

        $dto = new CreditNoteNCTDTO(null, null);

        $dto->setPerceptionIIBB($perceptionIIBB);

        $this->assertEquals($perceptionIIBB, $dto->getPayload()['PercepcionIIBB']);
    }

    public function testSetSalesConditionID()
    {
        // Prepare data
        $salesConditionID = 1;
        JWTAuth::shouldReceive('id')->andReturn(2);
        JWTAuth::shouldReceive('country')->andReturn('ar');

        $dto = new CreditNoteNCTDTO(null, null);
        $dto->setSalesConditionID($salesConditionID);
        $this->assertEquals($salesConditionID, $dto->getPayload()['IDCondicionVenta']);
    }

    public function testSetSalesConditionIDIsEmpty()
    {
        // Prepare data
        $salesConditionID = 2;
        JWTAuth::shouldReceive('id')->andReturn(1);
        JWTAuth::shouldReceive('country')->andReturn('ar');

        $dto = new CreditNoteNCTDTO(null, null);
        $dto->setSalesConditionID($salesConditionID);
        $this->assertEmpty($dto->getPayload()['IDCondicionVenta']);
    }

    public function testSetCurrencyId()
    {
        // Prepare data
        $currencyId = 2;
        JWTAuth::shouldReceive('id')->andReturn(1);
        JWTAuth::shouldReceive('country')->andReturn('ar');

        $dto = new CreditNoteNCTDTO(null, null);
        $dto->setCurrencyId($currencyId);
        $this->assertEquals($currencyId, $dto->getPayload()['IDMoneda']);
    }

    public function testSetExchangeRate()
    {
        // Prepare data
        $exchangeRate = 22.5;
        JWTAuth::shouldReceive('id')->andReturn(1);
        JWTAuth::shouldReceive('country')->andReturn('ar');

        $dto = new CreditNoteNCTDTO(null, null);
        $dto->setExchangeRate($exchangeRate);
        $this->assertEquals($exchangeRate, $dto->getPayload()['TipoCambio']);
    }

    public function testGetCommission()
    {
        // Prepare data
        JWTAuth::shouldReceive('id')->andReturn(1);
        JWTAuth::shouldReceive('country')->andReturn('ar');

        $dto = new CreditNoteNCTDTO(null, null);
        $dto->setAdditionalUserId(639);
        $dto->setCommission(22.09);
        $commission = $dto->getPayload()['Comision'];
        $this->assertNotNull($commission);
        $this->assertEquals(22.09, $commission);
    }

    public function testGetCommissionReturnsValueWhenSellerIDIsSet()
    {
        // Prepare data
        JWTAuth::shouldReceive('id')->andReturn(1);
        JWTAuth::shouldReceive('country')->andReturn('ar');

        $dto = new CreditNoteNCTDTO(null, null);
        $dto->setSellerID(55);
        $commission = $dto->getPayload()['Comision'];
        $this->assertNotNull($commission);
        $this->assertEquals(20, $commission);
    }

    public function testGetCommissionReturnsValueWhenAdditionalUserIdIsSet()
    {
        // Prepare data
        JWTAuth::shouldReceive('id')->andReturn(1);
        JWTAuth::shouldReceive('country')->andReturn('ar');

        $dto = new CreditNoteNCTDTO(null, null);
        $dto->setAdditionalUserId(639);
        $commission = $dto->getPayload()['Comision'];
        $this->assertNotNull($commission);
        $this->assertEquals(99.0, $commission);
    }
}
