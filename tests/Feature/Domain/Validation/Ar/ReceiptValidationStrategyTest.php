<?php

namespace Domain\Validation\Ar;

use App\Domain\Validation\Ar\ReceiptValidationStrategy;
use App\Models\Receipt;
use App\Models\Usuario;
use App\Repositories\Mssql\CollectionDetailRepository;
use App\Repositories\Mssql\EntryRepository;
use App\Repositories\Mssql\PersonaRepository;
use App\Repositories\Mssql\ReceiptRepository;
use App\Repositories\Mssql\UserRepository;
use Illuminate\Validation\ValidationException;
use Mockery\MockInterface;
use Tests\TestCase;

class ReceiptValidationStrategyTest extends TestCase
{

    protected $user;

    protected $country;

    private $email;

    protected $receiptValidationStrategy;

    public function setUp(): void
    {
        parent::setUp();
        $this->user = new Usuario(['IDUsuario' => 2]);
        $this->country = 'ar';
        $this->email = 'test@example.com';
        $planEndDate = now();

        $this->receiptValidationStrategy = new ReceiptValidationStrategy(
            $this->user,
            $this->email,
            $this->country,
            $planEndDate
        );
    }

    public function testValidStrategy()
    {
        $data = $this->mockPayload(
            userId: $this->user->IDUsuario,
        );

        $this->builderMock($data, $this->country);

        $rules = $this->receiptValidationStrategy->getRules($data);
        $this->assertIsArray($rules);
        $validator = validator(
            $data,
            $rules,
            $this->receiptValidationStrategy->getMessages(),
            $this->receiptValidationStrategy->getAttributes()
        );
        $this->assertTrue($validator->passes());
    }


    public function testGetRulesValidData()
    {
        // Test with valid data
        $data = $this->mockPayload();
        $this->builderMock($data, $this->country);

        $data['id'] = 1;
        $result = $this->receiptValidationStrategy->getRules($data);
        $this->assertIsArray($result);
        $this->assertArrayHasKey('id', $result);
        $this->assertArrayHasKey('sales_point_id', $result);
        $this->assertArrayHasKey('type', $result);
        $this->assertArrayHasKey('person.document_number', $result);
        $this->assertArrayHasKey('receipt_date', $result);
        $this->assertArrayHasKey('expiration_date', $result);
        $this->assertArrayHasKey('type_concept', $result);
        $this->assertArrayHasKey('amount_not_recorded', $result);
        $this->assertArrayHasKey('vat_perception', $result);
        $this->assertArrayHasKey('perception_iibb', $result);
        $this->assertArrayHasKey('currency_id', $result);
        $this->assertArrayHasKey('exchange_rate', $result);
        $this->assertArrayHasKey('person_id', $result);

        // Assert that keys have expected values
        $this->assertEquals('required', $result['sales_point_id'][0]);
        $this->assertEquals('required', $result['type'][0]);
        $this->assertEquals('required', $result['recipient_type']);
        $this->assertEquals('required', $result['person.document_type'][0]);
        $this->assertEquals('required_with:person.document_type', $result['person.document_number'][0]);
    }

    public function testGetRulesInvalidData()
    {
        $data = [];
        $result = $this->receiptValidationStrategy->getRules($data);
        $this->assertIsArray($result);
        $this->expectException(ValidationException::class);
        validator($data, $result)->validate();
    }

    public function testValidatesTypeFieldIsRequired()
    {
        $data = $this->mockPayload(
            type: null
        );
        $this->builderMock($data, $this->country);

        $rules = $this->receiptValidationStrategy->getRules($data);

        $validator = validator(
            $data,
            $rules,
            $this->receiptValidationStrategy->getMessages(),
            $this->receiptValidationStrategy->getAttributes()
        );
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('type', $errors);
        $this->assertEquals('Tenés que indicar el tipo de comprobante.', $errors['type'][0]);
    }

    public function testDocumentNumberWithCUIT()
    {
        $data = $this->mockPayload(
            documentType: 'CUIT',
            documentNumber: '20123456789',
        );
        $this->builderMock($data, $this->country);
        $rules = $this->receiptValidationStrategy->getRules($data);

        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('person.document_number', $errors);
        $this->assertEquals('El número de documento no es válido.', $errors['person.document_number'][0]);
    }

    public function testDocumentNumberWithDNI()
    {
        $data = $this->mockPayload(
            documentNumber: '12345678902',
        );

        $this->builderMock($data, $this->country);

        $rules = $this->receiptValidationStrategy->getRules($data);

        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('person.document_number', $errors);
        $this->assertEquals('El número de documento no es válido.', $errors['person.document_number'][0]);
    }

    public function testValidatesTypeField()
    {
        $data = $this->mockPayload(
            type: 'NXC'
        );
        $this->builderMock($data);
        $rules = $this->receiptValidationStrategy->getRules($data);

        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('type', $errors);
        $this->assertEquals('El tipo de comprobante seleccionado no es válido.', $errors['type'][0]);
    }

    public function testExportInvoiceRuleFailsWhenItemsHaveVat()
    {
        $data = $this->mockPayload(
            type: 'FCE',
            items: [
                [
                    'unit_price' => 100,
                    'vat' => 10
                ],
            ]
        );

        $this->builderMock($data, $this->country);
        $rules = $this->receiptValidationStrategy->getRules($data);

        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('type', $errors);
        $this->assertEquals('Los comprobantes de exportación estan exentos de IVA, por favor modifique el IVA de los productos.', $errors['type'][0]);
    }

    public function testExportInvoiceRuleFailsWhenPerceptionsArePresent()
    {
        $data = $this->mockPayload(
            type: 'FCE',
            VATPerception: 1.0,
            items: [
                [
                    'receipt_id' => 1,
                    'quantity' => 1,
                    'unit_price' => 100,
                    'vat' => 0
                ],
            ]
        );
        $this->builderMock($data, $this->country);
        $rules = $this->receiptValidationStrategy->getRules($data);

        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('type', $errors);
        $this->assertEquals('Los comprobantes de exportación estan exentos de percepciones, por favor modifique las percepciones de IVA e IIBB.', $errors['type'][0]);
    }

    public function testCreditNoteRuleFailsWhenReceiptHasAssociatedCharges()
    {
        $data = $this->mockPayload(
            id: 1,
            type: 'NCA'
        );
        $this->builderMock($data, associatedCharges: true);
        $rules = $this->receiptValidationStrategy->getRules($data);

        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('type', $errors);
        $this->assertEquals('No se puede guardar como nota de crédito porque tiene una cobranza asociada.', $errors['type'][0]);
    }

    public function testValidatesModeFieldIsRequired()
    {
        $data = $this->mockPayload(
            mode: null
        );
        $this->builderMock($data, $this->country);
        $rules = $this->receiptValidationStrategy->getRules($data);
        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('mode', $errors);
        $this->assertEquals('El modo es obligatorio.', $errors['mode'][0]);
    }

    public function testValidatesModeField()
    {
        $data = $this->mockPayload(
            mode: 'G'
        );
        $this->builderMock($data, $this->country);
        $rules = $this->receiptValidationStrategy->getRules($data);

        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('mode', $errors);
        $this->assertEquals('El modo seleccionado no es válido.', $errors['mode'][0]);
    }

    public function testValidatesClosedPeriodFailsForDateInClosedPeriod()
    {
        $data = $this->mockPayload(
            receiptDate: now()->format('d/m/Y')
        );
        $this->builderMock($data, $this->country, isEntry: false);
        $rules = $this->receiptValidationStrategy->getRules($data);

        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('receipt_date', $errors);
        $this->assertEquals('No puede agregar ni modificar un comprobante que se encuentre en un periodo cerrado.', $errors['receipt_date'][0]);
    }

    public function testValidatesReceiptDateFailsForInvalidDate()
    {
        $data = $this->mockPayload(
            receiptDate: now()->format('d/m/Y'),
        );
        $this->builderMock($data, $this->country, userLoadLimitDate: false);
        $rules = $this->receiptValidationStrategy->getRules($data);

        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('receipt_date', $errors);
        $this->assertEquals('No puede agregar ni modificar un comprobante con fecha anterior a la fecha límite de carga. Revisa tu configuración desde Mi cuenta > Datos de mi empresa > Datos impositivos.', $errors['receipt_date'][0]);
    }

    public function testExpirationDateIsRequired()
    {
        $data = $this->mockPayload(
            expirationDate: null
        );
        $this->builderMock($data, $this->country);
        $rules = $this->receiptValidationStrategy->getRules($data);

        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('expiration_date', $errors);
        $this->assertEquals('Tenés que ingresar la fecha de vencimiento.', $errors['expiration_date'][0]);
    }

    public function testExpirationDateMustBeAfterReceiptDate()
    {
        $data = $this->mockPayload(
            receiptDate: now()->format('d/m/Y'),
            expirationDate: now()->subDay()->format('d/m/Y'),
        );
        $this->builderMock($data, $this->country);
        $rules = $this->receiptValidationStrategy->getRules($data);

        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('expiration_date', $errors);
        $this->assertEquals('La fecha de vencimiento tiene que ser posterior a la fecha de emisión.', $errors['expiration_date'][0]);
    }

    public function testNumberIsRequired()
    {
        $data = $this->mockPayload(
            number: null
        );
        $this->builderMock($data, $this->country);
        $rules = $this->receiptValidationStrategy->getRules($data);

        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('number', $errors);
        $this->assertEquals('Tenés que ingresar el número de comprobante.', $errors['number'][0]);
    }

    public function testCheckReceiptAttributesRuleWhenInvoiceWithSameAttributesExists()
    {
        $data = $this->mockPayload(
            personId: 5,
            number: '00000001',
            fceMiPyME: true,
        );
        $this->builderMock($data, $this->country, findExistingInvoice: true);
        $rules = $this->receiptValidationStrategy->getRules($data);

        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('number', $errors);
        $this->assertEquals('Ya existe el tipo de comprobante y número de comprobante para el proveedor/Cliente seleccionado.', $errors['number'][0]);
    }

    public function testValidatesTypeConceptFieldIsRequiredAndNumeric()
    {
        $data = $this->mockPayload(
            typeConcept: null
        );
        $this->builderMock($data, $this->country);
        $rules = $this->receiptValidationStrategy->getRules($data);
        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('type_concept', $errors);
        $this->assertEquals('Tenés que ingresar el tipo de concepto.', $errors['type_concept'][0]);

        $data = $this->mockPayload(
            typeConcept: 'abc'
        );
        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('type_concept', $errors);
        $this->assertEquals('El tipo de concepto tiene que ser un valor numérico.', $errors['type_concept'][0]);
    }

    public function testValidatesAmountNotRecordedFieldIsRequiredDecimalAndMinZero()
    {
        $data = $this->mockPayload(
            amountNotRecorded: null
        );
        $this->builderMock($data, $this->country);
        $rules = $this->receiptValidationStrategy->getRules($data);
        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('amount_not_recorded', $errors);
        $this->assertEquals('Tenés que ingresar el monto no registrado.', $errors['amount_not_recorded'][0]);

        $data = $this->mockPayload(
            amountNotRecorded: 'invalid'
        );
        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('amount_not_recorded', $errors);
        $this->assertEquals('El monto no registrado tiene que ser un valor decimal.', $errors['amount_not_recorded'][0]);

        $data = $this->mockPayload(
            amountNotRecorded: '-1.00'
        );
        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('amount_not_recorded', $errors);
        $this->assertEquals('El monto no registrado tiene que ser mayor o igual a 0.', $errors['amount_not_recorded'][0]);
    }

    public function testValidatesVatPerceptionFieldIsRequiredDecimalAndMinZero()
    {
        $data = $this->mockPayload(
            VATPerception: null
        );
        $this->builderMock($data, $this->country);
        $rules = $this->receiptValidationStrategy->getRules($data);
        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('vat_perception', $errors);
        $this->assertEquals('Tenés que ingresar la percepción de IVA.', $errors['vat_perception'][0]);

        $data = $this->mockPayload(
            VATPerception: 'invalid'
        );
        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('vat_perception', $errors);
        $this->assertEquals('La percepción de IVA tiene que ser un valor decimal.', $errors['vat_perception'][0]);

        $data = $this->mockPayload(
            VATPerception: '-1.00'
        );
        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('vat_perception', $errors);
        $this->assertEquals('La percepción de IVA tiene que ser mayor o igual a 0.', $errors['vat_perception'][0]);
    }

    public function testValidatesPerceptionIIBBFieldIsRequiredDecimalAndMinZero()
    {
        $data = $this->mockPayload(
            perceptionIIBB: null
        );
        $this->builderMock($data, $this->country);
        $rules = $this->receiptValidationStrategy->getRules($data);
        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('perception_iibb', $errors);
        $this->assertEquals('Tenés que ingresar la percepción de IIBB.', $errors['perception_iibb'][0]);

        $data = $this->mockPayload(
            perceptionIIBB: 'invalid'
        );
        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('perception_iibb', $errors);
        $this->assertEquals('La percepción de IIBB tiene que ser un valor decimal.', $errors['perception_iibb'][0]);

        $data = $this->mockPayload(
            perceptionIIBB: '-1.00'
        );
        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('perception_iibb', $errors);
        $this->assertEquals('La percepción de IIBB tiene que ser mayor o igual a 0.', $errors['perception_iibb'][0]);
    }

    public function testValidatesCurrencyIdFieldIsRequiredAndNumeric()
    {
        $data = $this->mockPayload(
            currencyId: null
        );
        $this->builderMock($data, $this->country);
        $rules = $this->receiptValidationStrategy->getRules($data);
        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('currency_id', $errors);
        $this->assertEquals('Tenés que indicar la moneda.', $errors['currency_id'][0]);

        $data = $this->mockPayload(
            currencyId: 'abc'
        );

        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('currency_id', $errors);
        $this->assertEquals('La moneda tiene que ser un valor numérico.', $errors['currency_id'][0]);

        $data = $this->mockPayload(
            currencyId: 0
        );
        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('currency_id', $errors);
        $this->assertEquals('La moneda seleccionada no es válida.', $errors['currency_id'][0]);
    }

    public function testValidatesExchangeRateFieldIsRequiredDecimalAndMinZero()
    {
        $data = $this->mockPayload(
            exchangeRate: null
        );
        $this->builderMock($data, $this->country);
        $rules = $this->receiptValidationStrategy->getRules($data);
        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('exchange_rate', $errors);
        $this->assertEquals('Tenés que ingresar el tipo de cambio.', $errors['exchange_rate'][0]);

        $data = $this->mockPayload(
            exchangeRate: 'invalid'
        );
        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('exchange_rate', $errors);
        $this->assertEquals('El tipo de cambio tiene que ser un valor decimal.', $errors['exchange_rate'][0]);

        $data = $this->mockPayload(
            exchangeRate: '-1.00'
        );
        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('exchange_rate', $errors);
        $this->assertEquals('El tipo de cambio tiene que ser mayor o igual a 0.', $errors['exchange_rate'][0]);
    }

    public function testValidatesPersonIdFieldNotExistsWithUserId()
    {
        $data = $this->mockPayload(
            personId: 9999
        );
        $this->builderMock($data, $this->country);
        $rules = $this->receiptValidationStrategy->getRules($data);

        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('person_id', $errors);
        $this->assertEquals('La persona seleccionada no existe.', $errors['person_id'][0]);
    }

    public function testJurisdictionIdRequiredIfPerceptionIIBBbGreaterThanZero()
    {
        $data = $this->mockPayload(
            perceptionIIBB: 10,
        );
        $this->builderMock($data, $this->country);
        $rules = $this->receiptValidationStrategy->getRules($data);

        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('jurisdiction_id', $errors);
        $this->assertEquals('Tenés que indicar la jurisdicción cuando hay una percepción de IIBB.', $errors['jurisdiction_id'][0]);
    }

    public function testJurisdictionIdExistsInDatabase()
    {
        $data = $this->mockPayload(
            perceptionIIBB: 10,
            jurisdictionId: 9999
        );
        $this->builderMock($data, $this->country);
        $rules = $this->receiptValidationStrategy->getRules($data);

        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('jurisdiction_id', $errors);
        $this->assertEquals('La jurisdicción seleccionada no existe.', $errors['jurisdiction_id'][0]);
    }

    public function testValidJurisdictionCustomValidation()
    {
        $data = $this->mockPayload(
            perceptionIIBB: 0,
            jurisdictionId: 1
        );
        $this->builderMock($data, $this->country);
        $rules = $this->receiptValidationStrategy->getRules($data);
        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('jurisdiction_id', $errors);
        $this->assertEquals('Si informa la jurisdicción debe informar el IIBB.', $errors['jurisdiction_id'][0]);
    }

    public function mockPayload(
        $id = null,
        $userId = 2,
        $salesPointId = 1,
        $personId = 1,
        $recipientType = "individual",
        $documentType = "DNI",
        $documentNumber = "44444444",
        $mode = 'O',
        $type = 'FCA',
        $receiptDate = "23/08/2024",
        $expirationDate = "23/09/2024",
        $totalNetAmount = '1500.50',
        $totalGrossAmount = '1815.60',
        $salesCondition = "efectivo",
        $number = "001-00001234",
        $typeConcept = 1,
        $highDate = "23/08/2024",
        $sent = true,
        $balance = '0.00',
        $amountNotRecorded = '0.00',
        $VATPerception = '0.00',
        $perceptionIIBB = '0.00',
        $salesConditionId = 1,
        $currencyId = 2,
        $exchangeRate = '365.25',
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
        $jurisdictionId = null,
        $userHigh = "admin",
        $userModify = "admin",
        $saleIntegrationId = 5678,
        $integrationId = 7890,
        $inventoryId = 1,
        $remittanceNumber = 1,
        $purchaseOrderNumber = 1,
        $additionalUserId = 111,
        $commission = '5.50',
        $salesOrderId = 222,
        $associatedReceipt = null,
        $dateServiceSince = "01/08/2024",
        $dateServiceTo = "31/08/2024",
        $externalRef = "EXT-123456",
        $posOriginId = 4,
        $modificationDate = "22/08/2024",
        $sellerId = 789,
        $VATPerceptionRG53293 = '0.00',
        $VATPerceptionRG532915 = '0.00',
        $afipObservations = "Sin observaciones",
        $fceMiPyME = false,
        $items = [
            [
                'receipt_id' => 1,
                'quantity' => 1,
                'vat' => 13,
                'unit_price' => 2000.00,
            ]
        ],
        $taxes = [],
    ): array
    {
        return [
            "id" => $id,
            "user_id" => $userId,
            "sales_point_id" => $salesPointId,
            "person_id" => $personId,
            "recipient_type" => $recipientType,
            "mode" => $mode,
            "type" => $type,
            "receipt_date" => $receiptDate,
            "expiration_date" => $expirationDate,
            "total_net_amount" => !is_null($totalNetAmount) ? $totalNetAmount : null,
            "total_gross_amount" => !is_null($totalGrossAmount) ? $totalGrossAmount : null,
            "sales_condition" => $salesCondition,
            "number" => $number,
            "type_concept" => $typeConcept,
            "high_date" => $highDate,
            "sent" => $sent,
            "balance" => $balance,
            "amount_not_recorded" => !is_null($amountNotRecorded) ? $amountNotRecorded : null,
            "vat_perception" => !is_null($VATPerception) ? $VATPerception : null,
            "perception_iibb" => !is_null($perceptionIIBB) ? $perceptionIIBB : null,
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
            "associated_receipt" => $associatedReceipt,
            "date_service_since" => $dateServiceSince,
            "date_service_to" => $dateServiceTo,
            "external_ref" => $externalRef,
            "pos_origin_id" => $posOriginId,
            "modification_date" => $modificationDate,
            "seller_id" => $sellerId,
            "vat_perception_rg53293" => !is_null($VATPerceptionRG53293) ? $VATPerceptionRG53293 : null,
            "vat_perception_rg532915" => !is_null($VATPerceptionRG532915) ? $VATPerceptionRG532915 : null,
            "afip_observations" => $afipObservations,
            "fceMiPyME" => $fceMiPyME,
            "items" => $items,
            "taxes" => $taxes,
            "person" => [
                "document_type" => $documentType,
                "document_number" => $documentNumber,
            ],
        ];
    }

    private function builderMock(
        array $data,
        bool $associatedCharges = false,
        bool $isEntry = true,
        bool $userLoadLimitDate = true,
        bool $findExistingInvoice = false,
        bool $person = true,
        bool $validateSequential = true
    )
    {
        $this->mock(CollectionDetailRepository::class, function (MockInterface $mock) use (
            $data,
            $associatedCharges,
            $isEntry,
            $userLoadLimitDate,
            $findExistingInvoice,
            $person,
            $validateSequential
        ) {
            $mock->shouldReceive('getTotalCollected')
                ->with($data['id'])
                ->andReturn(0);

            $mock->shouldReceive('hasAssociatedCharges')
                ->with($data['id'])
                ->andReturn($associatedCharges);
        });

        $this->mock(EntryRepository::class)
            ->shouldReceive('validateAccountingClosure')
            ->with($data['receipt_date'])
            ->andReturn($isEntry);

        $this->mock(PersonaRepository::class)
            ->shouldReceive('getById')
            ->with($data['person_id'])
            ->andReturn($person);

        $this->mock(ReceiptRepository::class, function (MockInterface $mock) use ($data, $findExistingInvoice, $validateSequential) {
            $getReceipt = $mock->shouldReceive('findExistingInvoice')
                ->with(
                    $data['type'],
                    intval($data['number']),
                    $data['person_id'],
                    $data['sales_point_id']
                )->andReturn($findExistingInvoice);

            $receipt = new Receipt();
            $receipt->Atributos = json_encode($data['attributes']);

            !$findExistingInvoice ? $getReceipt->andReturnNull() : $getReceipt->andReturn($receipt);

            $mock->shouldReceive('calculateOutstandingReceiptBalance')
                ->with(
                    $data['id'],
                    $data['person_id']
                )
                ->andReturn(100);

            $mock->shouldReceive('validateSequential')
                ->with(
                    $data['id'],
                    $data['sales_point_id'],
                    $data['number'],
                    $data['type'],
                    $data['fceMiPyME']
                )->andReturn($validateSequential);
        });

        $this->mock(UserRepository::class)->shouldReceive('validateLoadLimitDate')
            ->with($data['receipt_date'])
            ->andReturn($userLoadLimitDate);
    }
}
