<?php

namespace Tests\Feature\Domain\DTO\Ar;

use App\Domain\DTO\Ar\InvoiceDTO;
use Tests\TestCase;

class InvoiceDTOTest extends TestCase
{
    public function testConstructWithParameters()
    {
        // Prepare data
        $userId = 56724;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceDTO($userId, $country);
        $dto->setSalesConditionID(383043);
        $dto->setType('FCA');
        $dto->setMode('O');
        $dto->setCurrencyId(53571);
        // Test user ID and country
        $this->assertEquals($userId, $dto->getPayload()['IDUsuario']);
    }

    public function testSetId()
    {

        $id = 15057363;

        // Prepare data
        $userId = 56724;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceDTO($userId, $country);
        $dto->setSalesConditionID(383043);
        $dto->setType('FCA');
        $dto->setMode('O');
        $dto->setCurrencyId(53571);
        $dto->setExchangeRate(1.0);

        $dto->setId($id);
        $this->assertEquals($id, $dto->getPayload()['IDComprobante']);
    }

    public function testSetSalesPointID()
    {
        $salesPointId = 1234;

        // Prepare data
        $userId = 56724;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceDTO($userId, $country);
        $dto->setSalesConditionID(383043);
        $dto->setType('FCA');
        $dto->setMode('O');
        $dto->setCurrencyId(53571);
        $dto->setExchangeRate(1.0);

        //Call the method to be tested
        $dto->setSalesPointID($salesPointId);

        // Test Sales Point ID
        $this->assertEquals($salesPointId, $dto->getPayload()['IDPuntoVenta']);
    }

    public function testSetPersonId()
    {
        $personId = 1;

        // Prepare data
        $userId = 56724;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceDTO($userId, $country);
        $dto->setSalesConditionID(383043);
        $dto->setType('FCA');
        $dto->setMode('O');
        $dto->setCurrencyId(53571);
        $dto->setExchangeRate(1.0);

        $dto->setPersonId($personId);

        $this->assertEquals($personId, $dto->getPayload()['IDPersona']);
    }

    public function testSetRecipientType()
    {
        $recipientType = 'individual';

        // Prepare data
        $userId = 56724;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceDTO($userId, $country);
        $dto->setSalesConditionID(383043);
        $dto->setType('FCA');
        $dto->setMode('O');
        $dto->setCurrencyId(53571);
        $dto->setExchangeRate(1.0);

        $dto->setRecipientType($recipientType);

        $this->assertEquals("INDIVIDUAL", $dto->getPayload()['TipoDestinatario']);
    }

    public function testSetDocumentNumber()
    {
        $documentNumber = '1233211231';

        // Prepare data
        $userId = 56724;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceDTO($userId, $country);
        $dto->setSalesConditionID(383043);
        $dto->setType('FCA');
        $dto->setMode('O');
        $dto->setCurrencyId(53571);
        $dto->setExchangeRate(1.0);

        $dto->setDocumentNumber($documentNumber);

        $this->assertEquals($documentNumber, $dto->getPayload()['NroDocumento']);
    }

    public function testSetMode()
    {
        $mode = 'O';

        // Prepare data
        $userId = 56724;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceDTO($userId, $country);
        $dto->setSalesConditionID(383043);
        $dto->setType('FCA');
        $dto->setMode($mode);
        $dto->setCurrencyId(53571);
        $dto->setExchangeRate(1.0);

        $this->assertEquals($mode, $dto->getPayload()['Modo']);
    }

    public function testSetReceiptDate()
    {
        $receiptDate = '01/01/2021';

        // Prepare data
        $userId = 56724;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceDTO($userId, $country);
        $dto->setSalesConditionID(383043);
        $dto->setType('FCA');
        $dto->setMode('O');
        $dto->setCurrencyId(53571);
        $dto->setExchangeRate(1.0);

        $dto->setReceiptDate($receiptDate);
        $this->assertEquals($receiptDate, $dto->getPayload()['FechaComprobante']->format('d/m/Y'));
    }

    public function testSetReceiptDateWhenDateFormatIsInvalid()
    {
        $receiptDate = '2021.01.01'; // Invalid date format, expected 'd/m/Y'

        // Prepare data
        $userId = 56724;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceDTO($userId, $country);
        $dto->setSalesConditionID(383043);
        $dto->setType('FCA');
        $dto->setMode('O');
        $dto->setCurrencyId(53571);
        $dto->setExchangeRate(1.0);

        try {
            $dto->setReceiptDate($receiptDate);
        } catch (\Exception $e) {
            $this->assertStringContainsString('Invalid date format:', $e->getMessage());
        }
    }

    public function testSetExpirationDate()
    {
        $expirationDate = '01/01/2021';

        // Prepare data
        $userId = 56724;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceDTO($userId, $country);
        $dto->setSalesConditionID(383043);
        $dto->setType('FCA');
        $dto->setMode('O');
        $dto->setCurrencyId(53571);
        $dto->setExchangeRate(1.0);

        $dto->setExpirationDate($expirationDate);
        $this->assertEquals($expirationDate, $dto->getPayload()['FechaVencimiento']->format('d/m/Y'));
    }

    public function testSetExpirationDateWhenDateFormatIsInvalid()
    {
        $expirationDate = '2021.01.01'; // Invalid date format, expected 'd/m/Y'

        // Prepare data
        $userId = 56724;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceDTO($userId, $country);
        $dto->setSalesConditionID(383043);
        $dto->setType('FCA');
        $dto->setMode('O');
        $dto->setCurrencyId(53571);
        $dto->setExchangeRate(1.0);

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
        $userId = 56724;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceDTO($userId, $country);
        $dto->setSalesConditionID(383043);
        $dto->setType('FCA');
        $dto->setMode('O');
        $dto->setCurrencyId(53571);
        $dto->setExchangeRate(1.0);

        $dto->setTotalNetAmount($totalNetAmount);
        $this->assertEquals($totalNetAmount, $dto->getPayload()['ImporteTotalNeto']);
    }

    public function testSetTotalNetAmountWithNegativeAmount()
    {
        $totalNetAmount = -600.75;

        // Prepare data
        $userId = 56724;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceDTO($userId, $country);
        $dto->setSalesConditionID(383043);
        $dto->setType('FCA');
        $dto->setMode('O');
        $dto->setCurrencyId(53571);
        $dto->setExchangeRate(1.0);

        $dto->setTotalNetAmount($totalNetAmount);
        $this->assertEquals($totalNetAmount, $dto->getPayload()['ImporteTotalNeto']);
    }

    public function testSetTotalGrossAmount()
    {
        $totalGrossAmount = 500.50;

        // Prepare data
        $userId = 56724;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceDTO($userId, $country);
        $dto->setSalesConditionID(383043);
        $dto->setType('FCA');
        $dto->setMode('O');
        $dto->setCurrencyId(53571);
        $dto->setExchangeRate(1.0);

        $dto->setTotalGrossAmount($totalGrossAmount);
        $this->assertEquals($totalGrossAmount, $dto->getPayload()['ImporteTotalBruto']);
    }

    public function testSetTotalGrossAmountWithNegativeAmount()
    {
        $totalGrossAmount = -600.75;

        // Prepare data
        $userId = 56724;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceDTO($userId, $country);
        $dto->setSalesConditionID(383043);
        $dto->setType('FCA');
        $dto->setMode('O');
        $dto->setCurrencyId(53571);
        $dto->setExchangeRate(1.0);

        $dto->setTotalGrossAmount($totalGrossAmount);
        $this->assertEquals($totalGrossAmount, $dto->getPayload()['ImporteTotalBruto']);
    }

    public function testSetSalesCondition()
    {
        $salesCondition = "Efectivo";

        // Prepare data
        $userId = 56724;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceDTO($userId, $country);
        $dto->setType('FCA');
        $dto->setMode('O');
        $dto->setCurrencyId(53571);
        $dto->setExchangeRate(1.0);

        $dto->setSalesCondition($salesCondition);
        $this->assertEquals($salesCondition, $dto->getPayload()['CondicionVenta']);
    }

    public function testSetSalesConditionIsEmpty()
    {
        $salesCondition = 'test';

        // Prepare data
        $userId = 56724;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceDTO($userId, $country);
        $dto->setType('FCA');
        $dto->setMode('O');
        $dto->setCurrencyId(53571);
        $dto->setExchangeRate(1.0);

        try {
            $dto->setSalesCondition($salesCondition);
            $dto->getPayload();
        } catch (\Exception $e) {
            $this->assertStringContainsString('La condicion de venta no se encuentra configurada.', $e->getMessage());
        }
    }

    public function testSetNumber()
    {
        $number = '100';

        // Prepare data
        $userId = 56724;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceDTO($userId, $country);
        $dto->setSalesConditionID(383043);
        $dto->setType('FCA');
        $dto->setMode('O');
        $dto->setCurrencyId(53571);
        $dto->setExchangeRate(1.0);

        $dto->setNumber($number);
        $this->assertEquals($number, $dto->getPayload()['Numero']);
    }

    public function testSetNumberWithEmptyString()
    {
        $number = '';

        // Prepare data
        $userId = 56724;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceDTO($userId, $country);
        $dto->setSalesConditionID(383043);
        $dto->setType('FCA');
        $dto->setMode('O');
        $dto->setCurrencyId(53571);
        $dto->setExchangeRate(1.0);

        $dto->setNumber($number);
        $this->assertEquals(0, $dto->getPayload()['Numero']);
    }

    public function testSetTypeConcept()
    {
        $typeConcept = 123;

        // Prepare data
        $userId = 56724;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceDTO($userId, $country);
        $dto->setSalesConditionID(383043);
        $dto->setType('FCA');
        $dto->setMode('O');
        $dto->setCurrencyId(53571);
        $dto->setExchangeRate(1.0);

        $dto->setTypeConcept($typeConcept);

        $this->assertEquals($typeConcept, $dto->getPayload()['TipoConcepto']);
    }

    public function testSetHighDateWithValidDate()
    {
        $highDate = "2021-01-15";

        // Prepare data
        $userId = 56724;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceDTO($userId, $country);
        $dto->setSalesConditionID(383043);
        $dto->setType('FCA');
        $dto->setMode('O');
        $dto->setCurrencyId(53571);
        $dto->setExchangeRate(1.0);

        $dto->setHighDate($highDate);
        $this->assertEquals($highDate, $dto->getPayload()['FechaAlta']->format('Y-m-d'));
    }

    public function testSetHighDateWithNullDate()
    {
        $highDate = null;

        // Prepare data
        $userId = 56724;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceDTO($userId, $country);
        $dto->setSalesConditionID(383043);
        $dto->setType('FCA');
        $dto->setMode('O');
        $dto->setCurrencyId(53571);
        $dto->setExchangeRate(1.0);

        $dto->setHighDate($highDate);
        $this->assertNotNull($dto->getPayload()['FechaAlta']);
    }

    public function testSetHighDateWithInvalidDate()
    {
        $highDate = "invalid-date";

        // Prepare data
        $userId = 56724;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceDTO($userId, $country);
        $dto->setSalesConditionID(383043);
        $dto->setType('FCA');
        $dto->setMode('O');
        $dto->setCurrencyId(53571);
        $dto->setExchangeRate(1.0);

        try {
            $dto->setHighDate($highDate);
        } catch (\Exception $e) {
            $this->assertStringContainsString('Invalid date format:', $e->getMessage());
        }
    }

    public function testSetSent()
    {
        // Prepare data
        $userId = 56724;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceDTO($userId, $country);
        $dto->setSalesConditionID(383043);
        $dto->setType('FCA');
        $dto->setMode('O');
        $dto->setCurrencyId(53571);
        $dto->setExchangeRate(1.0);

        $dto->setSent(true);

        $this->assertTrue($dto->getPayload()['Enviada']);
    }

    public function testSetBalance()
    {
        $balance = 55.50;

        // Prepare data
        $userId = 56724;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceDTO($userId, $country);
        $dto->setSalesConditionID(383043);
        $dto->setType('FCA');
        $dto->setMode('O');
        $dto->setCurrencyId(53571);
        $dto->setExchangeRate(1.0);

        $dto->setBalance($balance);
        $this->assertEquals($balance, $dto->getPayload()['Saldo']);
    }

    public function testSetAmountNotRecorded()
    {
        $amountNotRecorded = 123.50;

        // Prepare data
        $userId = 56724;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceDTO($userId, $country);
        $dto->setSalesConditionID(383043);
        $dto->setType('FCA');
        $dto->setMode('O');
        $dto->setCurrencyId(53571);
        $dto->setExchangeRate(1.0);

        $dto->setAmountNotRecorded($amountNotRecorded);
        $this->assertEquals($amountNotRecorded, $dto->getPayload()['ImporteNoGrabado']);
    }

    public function testSetVATPerception()
    {
        $VATPerception = 123.05;

        // Prepare data
        $userId = 56724;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceDTO($userId, $country);
        $dto->setSalesConditionID(383043);
        $dto->setType('FCA');
        $dto->setMode('O');
        $dto->setCurrencyId(53571);
        $dto->setExchangeRate(1.0);

        $dto->setVATPerception($VATPerception);
        $this->assertEquals($VATPerception, $dto->getPayload()['PercepcionIVA']);
    }

    public function testSetPerceptionIIBB()
    {
        $perceptionIIBB = 123;

        // Prepare data
        $userId = 56724;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceDTO($userId, $country);
        $dto->setSalesConditionID(383043);
        $dto->setType('FCA');
        $dto->setMode('O');
        $dto->setCurrencyId(53571);
        $dto->setExchangeRate(1.0);

        $dto->setPerceptionIIBB($perceptionIIBB);
        $this->assertEquals($perceptionIIBB, $dto->getPayload()['PercepcionIIBB']);
    }

    public function testSetSalesConditionID()
    {
        $salesConditionID = 383043;

        // Prepare data
        $userId = 56724;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceDTO($userId, $country);
        $dto->setType('FCA');
        $dto->setMode('O');
        $dto->setCurrencyId(53571);
        $dto->setExchangeRate(1.0);

        $dto->setSalesConditionID($salesConditionID);
        $this->assertEquals($salesConditionID, $dto->getPayload()['IDCondicionVenta']);
    }

    public function testSetSalesConditionIDIsEmpty()
    {
        $salesConditionID = 2;

        // Prepare data
        $userId = 56724;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceDTO($userId, $country);
        $dto->setType('FCA');
        $dto->setMode('O');
        $dto->setCurrencyId(53571);
        $dto->setExchangeRate(1.0);

        try {
            $dto->setSalesConditionID($salesConditionID);
            $dto->getPayload();
        } catch (\Exception $e) {
            $this->assertStringContainsString('La condicion de venta no se encuentra configurada.', $e->getMessage());
        }
    }

    public function testSetCurrencyId()
    {
        $currencyId = 53571;

        // Prepare data
        $userId = 56724;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceDTO($userId, $country);
        $dto->setSalesConditionID(383043);
        $dto->setType('FCA');
        $dto->setMode('O');
        $dto->setCurrencyId(53571);
        $dto->setExchangeRate(1.0);

        $dto->setCurrencyId($currencyId);
        $this->assertEquals($currencyId, $dto->getPayload()['IDMoneda']);
    }

    public function testSetExchangeRate()
    {
        $exchangeRate = 22.5;

        // Prepare data
        $userId = 56724;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceDTO($userId, $country);
        $dto->setSalesConditionID(383043);
        $dto->setType('FCA');
        $dto->setMode('O');
        $dto->setCurrencyId(53571);
        $dto->setExchangeRate(1.0);

        $dto->setExchangeRate($exchangeRate);
        $this->assertEquals($exchangeRate, $dto->getPayload()['TipoDeCambio']);
    }

    public function testGetCommission()
    {
        // Prepare data
        $userId = 56724;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceDTO($userId, $country);
        $dto->setSalesConditionID(383043);
        $dto->setType('FCA');
        $dto->setMode('O');
        $dto->setCurrencyId(53571);
        $dto->setExchangeRate(1.0);

        $dto->setAdditionalUserId(639);
        $dto->setCommission(22.09);
        $commission = $dto->getPayload()['Comision'];
        $this->assertNotNull($commission);
        $this->assertEquals(22.09, $commission);
    }

    public function testGetCommissionReturnsValueWhenSellerIDIsSet()
    {
        // Prepare data
        $userId = 56724;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceDTO($userId, $country);
        $dto->setSalesConditionID(383043);
        $dto->setType('FCA');
        $dto->setMode('O');
        $dto->setCurrencyId(53571);
        $dto->setExchangeRate(1.0);

        $dto->setSellerID(55);
        $commission = $dto->getPayload()['Comision'];
        $this->assertNotNull($commission);
        $this->assertEquals(20, $commission);
    }

    public function testGetCommissionReturnsValueWhenAdditionalUserIdIsSet()
    {
        // Prepare data
        $userId = 56724;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new InvoiceDTO($userId, $country);
        $dto->setSalesConditionID(383043);
        $dto->setType('FCA');
        $dto->setMode('O');
        $dto->setCurrencyId(53571);
        $dto->setExchangeRate(1.0);

        $dto->setAdditionalUserId(639);
        $commission = $dto->getPayload()['Comision'];
        $this->assertNotNull($commission);
        $this->assertEquals(99.0, $commission);
    }
}
