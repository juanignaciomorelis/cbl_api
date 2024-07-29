<?php

namespace Domain\DTO\Arg;

use App\Domain\DTO\Arg\CreditNoteNCBDTO;
use Tests\TestCase;

class CreditNoteNCBDTOTest extends TestCase
{
    public function testConstructWithParameters()
    {
        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new CreditNoteNCBDTO($userId, $country);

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
        $dto = new CreditNoteNCBDTO($userId, $country);

        $dto->setId($id);
        $this->assertEquals($id, $dto->getPayload()['IDComprobante']);
    }

    public function testSetSalesPointID()
    {
        $salesPointId = 1234;

        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new CreditNoteNCBDTO($userId, $country);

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
        $dto = new CreditNoteNCBDTO($userId, $country);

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
        $dto = new CreditNoteNCBDTO($userId, $country);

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
        $dto = new CreditNoteNCBDTO($userId, $country);

        $dto->setDocumentNumber($documentNumber);

        $this->assertEquals($documentNumber, $dto->getPayload()['NumeroDocumento']);
    }

    public function testSetMode()
    {
        $mode = 'test';

        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new CreditNoteNCBDTO($userId, $country);

        $dto->setMode($mode);
        $this->assertEquals($mode, $dto->getPayload()['Modo']);
    }

    public function testSetReceiptDate()
    {
        $receiptDate = now()->format('d/m/Y');

        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new CreditNoteNCBDTO($userId, $country);

        $dto->setReceiptDate($receiptDate);
        $this->assertEquals($receiptDate, $dto->getPayload()['FechaComprobante']->format('d/m/Y'));
    }

    public function testSetExpirationDate()
    {
        $expirationDate = now()->addDay()->format('d/m/Y');

        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new CreditNoteNCBDTO($userId, $country);

        $dto->setExpirationDate($expirationDate);
        $this->assertEquals($expirationDate, $dto->getPayload()['FechaVencimiento']->format('d/m/Y'));
    }

    public function testSetTotalNetAmount()
    {
        // Prepare data
        $totalNetAmount = 500.50;

        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new CreditNoteNCBDTO($userId, $country);
        $dto->setTotalNetAmount($totalNetAmount);
        $this->assertEquals($totalNetAmount, $dto->getPayload()['ImporteTotalNeto']);
    }

    public function testSetTotalNetAmountWithNegativeAmount()
    {
        // Prepare data
        $totalNetAmount = -600.75;

        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new CreditNoteNCBDTO($userId, $country);
        $dto->setTotalNetAmount($totalNetAmount);
        $this->assertEquals($totalNetAmount, $dto->getPayload()['ImporteTotalNeto']);
    }

    public function testSetTotalGrossAmount()
    {
        // Prepare data
        $totalGrossAmount = 500.50;

        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new CreditNoteNCBDTO($userId, $country);
        $dto->setTotalGrossAmount($totalGrossAmount);
        $this->assertEquals($totalGrossAmount, $dto->getPayload()['ImporteTotalBruto']);
    }

    public function testSetTotalGrossAmountWithNegativeAmount()
    {
        // Prepare data
        $totalGrossAmount = -600.75;

        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new CreditNoteNCBDTO($userId, $country);
        $dto->setTotalGrossAmount($totalGrossAmount);
        $this->assertEquals($totalGrossAmount, $dto->getPayload()['ImporteTotalBruto']);
    }

    public function testSetSalesCondition()
    {
        // Prepare data
        $salesCondition = "Cuenta corriente";

        // Prepare data
        $userId = 2;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new CreditNoteNCBDTO($userId, $country);
        $dto->setSalesCondition($salesCondition);
        $this->assertEquals($salesCondition, $dto->getPayload()['CondicionVenta']);
    }

    public function testSetSalesConditionIsEmpty()
    {
        // Prepare data
        $salesCondition = 'test';

        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new CreditNoteNCBDTO($userId, $country);
        $dto->setSalesCondition($salesCondition);
        $this->assertEmpty($dto->getPayload()['CondicionVenta']);
    }

    public function testSetNumber()
    {
        // Prepare data
        $number = '100';

        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new CreditNoteNCBDTO($userId, $country);
        $dto->setNumber($number);
        $this->assertEquals($number, $dto->getPayload()['Numero']);
    }

    public function testSetNumberWithEmptyString()
    {
        $number = '';

        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new CreditNoteNCBDTO($userId, $country);
        $dto->setNumber($number);
        $this->assertEquals(0, $dto->getPayload()['Numero']);
    }

    public function testSetTypeConcept()
    {
        $typeConcept = 123;

        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new CreditNoteNCBDTO($userId, $country);

        $dto->setTypeConcept($typeConcept);
        $this->assertEquals($typeConcept, $dto->getPayload()['TipoConcepto']);
    }

    public function testSetHighDateWithValidDate()
    {
        $highDate = "2021-01-15";

        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new CreditNoteNCBDTO($userId, $country);
        $dto->setHighDate($highDate);
        $this->assertEquals($highDate, $dto->getPayload()['FechaAlta']->format('Y-m-d'));
    }

    public function testSetHighDateWithNullDate()
    {
        $highDate = null;

        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new CreditNoteNCBDTO($userId, $country);
        $dto->setHighDate($highDate);
        $this->assertNotNull($dto->getPayload()['FechaAlta']);
    }

    public function testSetHighDateWithInvalidDate()
    {
        $highDate = "invalid-date";

        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new CreditNoteNCBDTO($userId, $country);

        try {
            $dto->setHighDate($highDate);
        } catch (\Exception $e) {
            $this->assertStringContainsString('Invalid date format:', $e->getMessage());
        }
    }

    public function testSetSent()
    {
        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new CreditNoteNCBDTO($userId, $country);

        $dto->setSent(true);
        $this->assertTrue($dto->getPayload()['Enviada']);
    }

    public function testSetBalance()
    {
        $balance = 55.50;

        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new CreditNoteNCBDTO($userId, $country);

        $dto->setBalance($balance);

        $this->assertEquals($balance, $dto->getPayload()['Saldo']);
    }

    public function testSetAmountNotRecorded()
    {
        $amountNotRecorded = 123.50;

        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new CreditNoteNCBDTO($userId, $country);

        $dto->setAmountNotRecorded($amountNotRecorded);
        $this->assertEquals($amountNotRecorded, $dto->getPayload()['ImporteNoGrabado']);
    }

    public function testSetVATPerception()
    {
        $VATPerception = 123.05;

        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new CreditNoteNCBDTO($userId, $country);

        $dto->setVATPerception($VATPerception);
        $this->assertEquals($VATPerception, $dto->getPayload()['PercepcionIVA']);
    }

    public function testSetPerceptionIIBB()
    {
        $perceptionIIBB = 123;

        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new CreditNoteNCBDTO($userId, $country);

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
        $dto = new CreditNoteNCBDTO($userId, $country);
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
        $dto = new CreditNoteNCBDTO($userId, $country);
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
        $dto = new CreditNoteNCBDTO($userId, $country);
        $dto->setCurrencyId($currencyId);
        $this->assertEquals($currencyId, $dto->getPayload()['IDMoneda']);
    }

    public function testSetExchangeRate()
    {
        // Prepare data
        $exchangeRate = 22.5;

        // Prepare data
        $userId = 1;
        $country = 'ar';

        // Call the constructor with parameters
        $dto = new CreditNoteNCBDTO($userId, $country);
        $dto->setExchangeRate($exchangeRate);
        $this->assertEquals($exchangeRate, $dto->getPayload()['TipoCambio']);
    }
}
