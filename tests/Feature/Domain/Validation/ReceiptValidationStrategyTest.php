<?php

namespace Tests\Domain\Validation\Ar;

use App\Domain\Validation\Ar\ReceiptValidationStrategy;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ReceiptValidationStrategyTest extends TestCase
{

    protected $userId;

    protected $country;

    protected $receiptValidationStrategy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->userId = 2;
        $this->country = 'ar';
        $this->receiptValidationStrategy = new ReceiptValidationStrategy($this->userId, $this->country);
    }

    public function testValid()
    {
        $data = $this->mockData();
        $rules = $this->receiptValidationStrategy->getRules($data);
        $this->assertIsArray($rules);
        $validator =validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $this->assertTrue($validator->passes());
    }


    public function testGetRulesValidData()
    {
        // Test with valid data
        $data = $this->mockData();
        $data['id'] = 1;
        $result = $this->receiptValidationStrategy->getRules($data);
        $this->assertIsArray($result);
        $this->assertArrayHasKey('id', $result);
        $this->assertArrayHasKey('sales_point_id', $result);
        $this->assertArrayHasKey('type', $result);
        $this->assertArrayHasKey('document_number', $result);
        $this->assertArrayHasKey('receipt_date', $result);
        $this->assertArrayHasKey('expiration_date', $result);
        $this->assertArrayHasKey('type_concept', $result);
        $this->assertArrayHasKey('sent', $result);
        $this->assertArrayHasKey('amount_not_recorded', $result);
        $this->assertArrayHasKey('vat_perception', $result);
        $this->assertArrayHasKey('perception_iibb', $result);
        $this->assertArrayHasKey('currency_id', $result);
        $this->assertArrayHasKey('exchange_rate', $result);
        $this->assertArrayHasKey('apply_perception_rg5329', $result);
        $this->assertArrayHasKey('person_id', $result);

        // Assert that keys have expected values
        $this->assertEquals('required', $result['sales_point_id'][0]);
        $this->assertEquals('required', $result['type'][0]);
        $this->assertEquals('required', $result['recipient_type']);
        $this->assertEquals('required', $result['document_type'][0]);
        $this->assertEquals('required', $result['document_number'][0]);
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
        $data = $this->mockData();
        unset($data['type']);
        $rules = $this->receiptValidationStrategy->getRules($data);

        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('type', $errors);
            $this->assertEquals('Tenés que indicar el tipo de comprobante.', $errors['type'][0]);
        }
    }

    public function testValidatesTypeField()
    {
        $data = $this->mockData();
        $data['type'] = 'INVALID';
        $rules = $this->receiptValidationStrategy->getRules($data);

        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('type', $errors);
            $this->assertEquals('El tipo de comprobante seleccionado no es válido.', $errors['type'][0]);
        }
    }

    public function testExportInvoiceRuleFailsWhenItemsHaveVat()
    {
        $data = $this->mockData();
        $data['type'] = 'FCE';
        $data['vat_perception'] = number_format(0.0, 2, '.', '');
        $data['perception_iibb'] = number_format(0.0, 2, '.', '');
        $data['items'] = [
            ['vat' => 10], // Producto con IVA
        ];

        $rules = $this->receiptValidationStrategy->getRules($data);

        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('type', $errors);
            $this->assertEquals('Los comprobantes de exportación estan exentos de IVA, por favor modifique el IVA de los productos.', $errors['type'][0]);
        }
    }

    public function testExportInvoiceRuleFailsWhenPerceptionsArePresent()
    {
        $data = $this->mockData();
        $data['type'] = 'FCE';
        $data['vat_perception'] = number_format(1.0, 2, '.', '');
        $data['perception_iibb'] = number_format(0.0, 2, '.', '');;
        $data['items'] = [];

        $rules = $this->receiptValidationStrategy->getRules($data);

        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('type', $errors);
            $this->assertEquals('Los comprobantes de exportación estan exentos de percepciones.', $errors['type'][0]);
        }
    }

    public function testExportInvoiceRulePassesWhenNoVatAndNoPerceptions()
    {
        $data = $this->mockData();
        $data['type'] = 'FCE';
        $data['vat_perception'] = number_format(0.0, 2, '.', '');
        $data['perception_iibb'] = number_format(0.0, 2, '.', '');
        $data['items'] = [
            ['vat' => 0], // Producto con IVA
        ];

        $rules = $this->receiptValidationStrategy->getRules($data);

        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $this->assertTrue($validator->passes());
    }

    public function testCreditNoteRuleFailsWhenReceiptHasAssociatedCharges()
    {
        $data = $this->mockData();
        $data['type'] = 'NCA';
        $data['id'] = 15057613;

        $rules = $this->receiptValidationStrategy->getRules($data);

        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('type', $errors);
            $this->assertEquals('No se puede guardar como nota de crédito porque tiene una cobranza asociada.', $errors['type'][0]);
        }
    }

    public function testCreditNoteRulePassesWhenReceiptHasNoAssociatedCharges()
    {
        $data = $this->mockData();
        $data['type'] = 'NCA';
        $data['id'] = 1;

        $rules = $this->receiptValidationStrategy->getRules($data);

        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $this->assertTrue($validator->passes());
    }

    public function testValidatesModeFieldIsRequired()
    {
        $data = $this->mockData();
        unset($data['mode']);
        $rules = $this->receiptValidationStrategy->getRules($data);

        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('mode', $errors);
            $this->assertEquals('El modo es obligatorio.', $errors['mode'][0]);
        }
    }

    public function testValidatesModeField()
    {
        $data = $this->mockData();
        $data['mode'] = 'G';
        $rules = $this->receiptValidationStrategy->getRules($data);

        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('mode', $errors);
            $this->assertEquals('El modo seleccionado no es válido.', $errors['mode'][0]);
        }
    }

    public function testValidatesClosedPeriodFailsForDateInClosedPeriod()
    {
        $userId = 26;
        $country = 'ar';
        $receiptValidationStrategy = new ReceiptValidationStrategy($userId, $country);
        $data = $this->mockData();
        $data['receipt_date'] = '14/08/2024';
        $rules = $receiptValidationStrategy->getRules($data);

        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('receipt_date', $errors);
            $this->assertEquals('No puede agregar ni modificar un comprobante que se encuentre en un periodo cerrado.', $errors['receipt_date'][0]);
        }
    }

    public function testValidatesClosedPeriodPassesForDateNotInClosedPeriod()
    {
        $userId = 26;
        $country = 'ar';
        $receiptValidationStrategy = new ReceiptValidationStrategy($userId, $country);
        $data = $this->mockData();
        $data['receipt_date'] = '02/01/2022';
        $data['expiration_date'] = '03/01/2022';
        $data['sales_point_id'] = 25;
        $data['person_id'] = 6376;
        $rules = $receiptValidationStrategy->getRules($data);

        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $this->assertTrue($validator->passes());
    }

    public function testValidatesReceiptDateFailsForInvalidDate()
    {
        $userId = 58006;
        $country = 'ar';
        $receiptValidationStrategy = new ReceiptValidationStrategy($userId, $country);
        $data = $this->mockData();
        $data['receipt_date'] = '21/12/2023';
        $rules = $receiptValidationStrategy->getRules($data);

        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('receipt_date', $errors);
            $this->assertEquals('No puede agregar ni modificar un comprobante con fecha anterior a la fecha límite de carga. Revisa tu configuración desde Mi cuenta > Datos de mi empresa > Datos impositivos.', $errors['receipt_date'][0]);
        }
    }

    public function testExpirationDateIsRequired()
    {
        $data = $this->mockData();
        unset($data['expiration_date']);
        $rules = $this->receiptValidationStrategy->getRules($data);

        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('expiration_date', $errors);
            $this->assertEquals('Tenés que ingresar la fecha de vencimiento.', $errors['expiration_date'][0]);
        }
    }

    public function testExpirationDateMustBeAfterReceiptDate()
    {
        $data = $this->mockData();
        $data['expiration_date'] = '01/01/2022';
        $data['receipt_date'] = '02/01/2022';
        $rules = $this->receiptValidationStrategy->getRules($data);

        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('expiration_date', $errors);
            $this->assertEquals('La fecha de vencimiento tiene que ser posterior a la fecha de emisión.', $errors['expiration_date'][0]);
        }
    }

    public function testNumberIsRequired()
    {
        $data = $this->mockData();
        unset($data['number']);
        $rules = $this->receiptValidationStrategy->getRules($data);

        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('number', $errors);
            $this->assertEquals('Tenés que ingresar el número.', $errors['number'][0]);
        }
    }

    public function testValidatesTypeConceptFieldIsRequiredAndNumeric()
    {
        $data = $this->mockData();
        unset($data['type_concept']);
        $rules = $this->receiptValidationStrategy->getRules($data);

        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('type_concept', $errors);
            $this->assertEquals('Tenés que ingresar el tipo de concepto.', $errors['type_concept'][0]);
        }

        $data['type_concept'] = 'abc';
        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('type_concept', $errors);
            $this->assertEquals('El tipo de concepto tiene que ser un valor numérico.', $errors['type_concept'][0]);
        }
    }

    public function testValidatesSentFieldIsRequiredAndBoolean()
    {
        $data = $this->mockData();
        unset($data['sent']);
        $rules = $this->receiptValidationStrategy->getRules($data);

        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('sent', $errors);
            $this->assertEquals('El campo "enviado" es obligatorio.', $errors['sent'][0]);
        }

        $data['sent'] = 'invalid';
        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('sent', $errors);
            $this->assertEquals('El campo "enviado" tiene que ser verdadero o falso.', $errors['sent'][0]);
        }
    }

    public function testValidatesAmountNotRecordedFieldIsRequiredDecimalAndMinZero()
    {
        $data = $this->mockData();
        unset($data['amount_not_recorded']); // Eliminar 'amount_not_recorded' para probar que es requerido
        $rules = $this->receiptValidationStrategy->getRules($data);

        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('amount_not_recorded', $errors);
            $this->assertEquals('Tenés que ingresar el monto no registrado.', $errors['amount_not_recorded'][0]);
        }

        $data['amount_not_recorded'] = 'invalid'; // Asignar un valor no decimal
        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('amount_not_recorded', $errors);
            $this->assertEquals('El monto no registrado tiene que ser un valor decimal.', $errors['amount_not_recorded'][0]);
        }

        $data['amount_not_recorded'] = '-1.00'; // Asignar un valor menor a 0
        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('amount_not_recorded', $errors);
            $this->assertEquals('El monto no registrado tiene que ser mayor o igual a 0.', $errors['amount_not_recorded'][0]);
        }
    }

    public function testValidatesVatPerceptionFieldIsRequiredDecimalAndMinZero()
    {
        $data = $this->mockData();
        $data['vat_perception'] = null; // Eliminar 'vat_perception' para probar que es requerido
        $rules = $this->receiptValidationStrategy->getRules($data);

        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('vat_perception', $errors);
            $this->assertEquals('Tenés que ingresar la percepción de IVA.', $errors['vat_perception'][0]);
        }

        $data['vat_perception'] = 'invalid'; // Asignar un valor no decimal
        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('vat_perception', $errors);
            $this->assertEquals('La percepción de IVA tiene que ser un valor decimal.', $errors['vat_perception'][0]);
        }

        $data['vat_perception'] = '-1.00'; // Asignar un valor menor a 0
        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('vat_perception', $errors);
            $this->assertEquals('La percepción de IVA tiene que ser mayor o igual a 0.', $errors['vat_perception'][0]);
        }
    }

    public function testValidatesPerceptionIibbFieldIsRequiredDecimalAndMinZero()
    {
        $data = $this->mockData();
        $data['perception_iibb'] = null; // Eliminar 'perception_iibb' para probar que es requerido
        $rules = $this->receiptValidationStrategy->getRules($data);

        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('perception_iibb', $errors);
            $this->assertEquals('Tenés que ingresar la percepción de IIBB.', $errors['perception_iibb'][0]);
        }

        $data['perception_iibb'] = 'invalid'; // Asignar un valor no decimal
        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('perception_iibb', $errors);
            $this->assertEquals('La percepción de IIBB tiene que ser un valor decimal.', $errors['perception_iibb'][0]);
        }

        $data['perception_iibb'] = '-1.00'; // Asignar un valor menor a 0
        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('perception_iibb', $errors);
            $this->assertEquals('La percepción de IIBB tiene que ser mayor o igual a 0.', $errors['perception_iibb'][0]);
        }
    }

    public function testValidatesCurrencyIdFieldIsRequiredAndNumeric()
    {
        $data = $this->mockData();
        unset($data['currency_id']); // Eliminar 'currency_id' para probar que es requerido
        $rules = $this->receiptValidationStrategy->getRules($data);

        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('currency_id', $errors);
            $this->assertEquals('Tenés que indicar la moneda.', $errors['currency_id'][0]);
        }

        $data['currency_id'] = 'abc'; // Asignar un valor no numérico
        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('currency_id', $errors);
            $this->assertEquals('La moneda tiene que ser un valor numérico.', $errors['currency_id'][0]);
        }

        $data['currency_id'] = 0;
        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('currency_id', $errors);
            $this->assertEquals('La moneda seleccionada no es válida.', $errors['currency_id'][0]);
        }
    }

    public function testValidatesExchangeRateFieldIsRequiredDecimalAndMinZero()
    {
        $data = $this->mockData();
        unset($data['exchange_rate']); // Eliminar 'exchange_rate' para probar que es requerido
        $rules = $this->receiptValidationStrategy->getRules($data);

        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('exchange_rate', $errors);
            $this->assertEquals('Tenés que ingresar el tipo de cambio.', $errors['exchange_rate'][0]);
        }

        $data['exchange_rate'] = 'invalid'; // Asignar un valor no decimal
        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('exchange_rate', $errors);
            $this->assertEquals('El tipo de cambio tiene que ser un valor decimal.', $errors['exchange_rate'][0]);
        }

        $data['exchange_rate'] = '-1.00'; // Asignar un valor menor a 0
        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('exchange_rate', $errors);
            $this->assertEquals('Tenés que ingresar un tipo de cambio válido.', $errors['exchange_rate'][0]);
        }
    }

    public function testValidatesApplyPerceptionRg5329FieldIsRequiredAndBoolean()
    {
        $data = $this->mockData();
        unset($data['apply_perception_rg5329']); // Eliminar 'apply_perception_rg5329' para probar que es requerido
        $rules = $this->receiptValidationStrategy->getRules($data);

        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('apply_perception_rg5329', $errors);
            $this->assertEquals('El campo "Aplicar percepción RG 5329" es obligatorio.', $errors['apply_perception_rg5329'][0]);
        }

        $data['apply_perception_rg5329'] = 'invalid'; // Asignar un valor no booleano
        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('apply_perception_rg5329', $errors);
            $this->assertEquals('El campo "Aplicar percepción RG 5329" tiene que ser verdadero o falso.', $errors['apply_perception_rg5329'][0]);
        }
    }

    public function testValidatesPersonIdFieldNotExistsWithUserId()
    {
        $userId = 1;
        $country = 'ar';
        $receiptValidationStrategy = new ReceiptValidationStrategy($userId, $country);
        $data = $this->mockData();

        // Casos en los que `person_id` existe y coincide con el `IDUsuario`
        $data['person_id'] = 1; // Suponiendo que el ID 1 existe para el usuario dado
        $rules = $receiptValidationStrategy->getRules($data);

        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('person_id', $errors);
            $this->assertEquals('La persona seleccionada no existe.', $errors['person_id'][0]);
        }
    }

    public function testJurisdictionIdIsNullableAndExists()
    {
        $data = $this->mockData();
        $data['jurisdiction_id'] = null;
        $rules = $this->receiptValidationStrategy->getRules($data);

        $validator = validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes());
        $validator->validate();

        $this->assertTrue($validator->passes());
    }

    public function testJurisdictionIdRequiredIfPerceptionIibbGreaterThanZero()
    {
        $data = $this->mockData();
        $data['perception_iibb'] = number_format(10, 2, '.', '');
        $data['jurisdiction_id'] = null;
        $rules = $this->receiptValidationStrategy->getRules($data);

        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('jurisdiction_id', $errors);
            $this->assertEquals('Tenés que indicar la jurisdicción cuando hay una percepción de IIBB.', $errors['jurisdiction_id'][0]);
        }
    }

    public function testJurisdictionIdExistsInDatabase()
    {
        $data = $this->mockData();
        $data['perception_iibb'] = number_format(10, 2, '.', '');
        $data['jurisdiction_id'] = 0;
        $rules = $this->receiptValidationStrategy->getRules($data);

        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('jurisdiction_id', $errors);
            $this->assertEquals('La jurisdicción seleccionada no existe.', $errors['jurisdiction_id'][0]);
        }
    }

    public function testValidJurisdictionCustomValidation()
    {
        $data = $this->mockData();
        $data['perception_iibb'] = number_format(0, 2, '.', '');
        $data['jurisdiction_id'] = 1;
        $rules = $this->receiptValidationStrategy->getRules($data);

        try {
            validator($data, $rules, $this->receiptValidationStrategy->getMessages(), $this->receiptValidationStrategy->getAttributes())->validate();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('jurisdiction_id', $errors);
            $this->assertEquals('Si informa la jurisdicción debe informar el IIBB.', $errors['jurisdiction_id'][0]);
        }
    }

    private function mockData(): array
    {
        return [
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
            'vat_perception' => number_format(0.0, 2, '.', ''),
            'perception_iibb' => number_format(0.0, 2, '.', ''),
            'currency_id' => 1,
            'exchange_rate' => number_format(1.0, 2, '.', ''),
            'apply_perception_rg5329' => '1',
            'person_id' => 2,
            'fceMiPYME' => 1,
            'items' => [],
            'taxes' => []
        ];
    }
}
