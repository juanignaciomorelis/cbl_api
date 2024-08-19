<?php

namespace App\Domain\Validation\Ar;

use App\Domain\Validation\ReceiptValidationInterface;
use App\Rules\Receipt\CreditNoteRule;
use App\Rules\Receipt\ExportInvoiceRule;
use App\Rules\Receipt\SequentialValidation;
use App\Rules\Receipt\ValidClosedPeriod;
use App\Rules\Receipt\ValidJurisdiction;
use App\Rules\Receipt\ValidReceiptDate;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class ReceiptValidationStrategy implements ReceiptValidationInterface
{

    public function __construct(private int $userId, private string $country)
    {
    }

    /**
     * @inheritDoc
     */
    public function getRules(array $data = []): array
    {
        return [
            'id' => [
                'sometimes',
                (isset($data['id']) && $data['id'] != 0) ? Rule::exists('Comprobantes', 'IDComprobante')->where('IDUsuario', $this->userId) : 'nullable',
                //new CheckCollectionAmount($data['total']),
                new SequentialValidation($this->userId, Arr::only($data, ['mode', 'sales_point_id', 'type', 'number', 'fceMiPYME'])),
            ],
            'sales_point_id' => [
                'required',
                Rule::exists('PuntosDeVenta', 'IDPuntoVenta')->where('IDUsuario', $this->userId),
            ],
            'type' => [
                'required',
                Rule::in(['FCA', 'FCB', 'FCC', 'FCE', 'FCM', 'NCA', 'NCB', 'NCC', 'NCE', 'NCM', 'NCT', 'NDA', 'NDB', 'NDC', 'NDE', 'NDM', 'RCA', 'RCB', 'RCC', 'SIN', 'COT', 'PRE']),
                new ExportInvoiceRule(Arr::only($data, ['vat_perception', 'perception_iibb', 'items'])),
                new CreditNoteRule($data['id'] ?? 0),
            ],
            'recipient_type' => 'required',
            'document_type' => ['required', Rule::in(['CUIT', 'DNI',])],
            'document_number' => ['required', 'numeric', 'digits_between:7,11'],
            'mode' => ['required', Rule::in(['E', 'T', 'O',])],
            'receipt_date' => [
                'required',
                'date_format:d/m/Y',
                new ValidClosedPeriod($this->userId),
                new ValidReceiptDate($this->userId, $this->country, Arr::get($data, 'type'))
            ],
            'expiration_date' => ['required', 'date_format:d/m/Y', 'after:receipt_date'],
            'number' => ['required', 'string'],
            'type_concept' => ['required', 'numeric'],
            'sent' => ['required', 'boolean'],
            'amount_not_recorded' => ['required', 'decimal:2', 'min:0',],
            'vat_perception' => ['required', 'decimal:2', 'min:0',],
            'perception_iibb' => ['required', 'decimal:2', 'min:0',],
            'currency_id' => ['required', 'numeric', 'exists:Monedas,IDMoneda'],
            'exchange_rate' => ['required', 'decimal:2', 'min:0',],
            'apply_perception_rg5329' => ['required', 'boolean'],
            'person_id' => [
                'sometimes',
                Rule::exists('Personas', 'IDPersona')->where('IDUsuario', $this->userId),
            ],
            'jurisdiction_id' => [
                'nullable',
                'exists:Jurisdicciones,IDJurisdiccion',
                Rule::requiredIf(Arr::get($data, 'perception_iibb', 0) > 0),
                new ValidJurisdiction(Arr::get($data, 'perception_iibb', 0)),
            ],
            //'items' => ['required', 'array'],
            //'taxes' => ['required', 'array'],
        ];
    }

    /**
     * @inheritDoc
     */
    public function getMessages(): array
    {
        return [
            'id.exists' => 'El ID informado no existe.',
            'sales_point_id.required' => 'El punto de venta es obligatorio.',
            'sales_point_id.exists' => 'El punto de venta no es válido.',
            'type.required' => 'Tenés que indicar el tipo de comprobante.',
            'type.in' => 'El tipo de comprobante seleccionado no es válido.',
            'recipient_type.required' => 'El tipo de receptor es obligatorio.',
            'document_type.required' => 'Tenés que indicar el tipo de documento.',
            'document_type.in' => 'El tipo de documento seleccionado no es válido.',
            'document_number.required' => 'Tenés que ingresar el número de documento.',
            'document_number.numeric' => 'El número de documento tiene que ser un valor numérico.',
            'document_number.digits_between' => 'El número de documento tiene que tener entre 7 y 11 dígitos.',
            'mode.required' => 'El modo es obligatorio.',
            'mode.in' => 'El modo seleccionado no es válido.',
            'receipt_date.required' => 'Tenés que ingresar la fecha de emisión.',
            'receipt_date.date_format' => 'La fecha de emisión tiene que estar en formato día/mes/año.',
            'expiration_date.required' => 'Tenés que ingresar la fecha de vencimiento.',
            'expiration_date.date_format' => 'La fecha de vencimiento tiene que estar en formato día/mes/año.',
            'expiration_date.after' => 'La fecha de vencimiento tiene que ser posterior a la fecha de emisión.',
            'number.required' => 'Tenés que ingresar el número.',
            'number.string' => 'El número tiene que ser una cadena de texto.',
            'type_concept.required' => 'Tenés que ingresar el tipo de concepto.',
            'type_concept.numeric' => 'El tipo de concepto tiene que ser un valor numérico.',
            'sent.required' => 'El campo "enviado" es obligatorio.',
            'sent.boolean' => 'El campo "enviado" tiene que ser verdadero o falso.',
            'amount_not_recorded.required' => 'Tenés que ingresar el monto no registrado.',
            'amount_not_recorded.decimal' => 'El monto no registrado tiene que ser un valor decimal.',
            'amount_not_recorded.min' => 'El monto no registrado tiene que ser mayor o igual a 0.',
            'vat_perception.required' => 'Tenés que ingresar la percepción de IVA.',
            'vat_perception.decimal' => 'La percepción de IVA tiene que ser un valor decimal.',
            'vat_perception.min' => 'La percepción de IVA tiene que ser mayor o igual a 0.',
            'perception_iibb.required' => 'Tenés que ingresar la percepción de IIBB.',
            'perception_iibb.decimal' => 'La percepción de IIBB tiene que ser un valor decimal.',
            'perception_iibb.min' => 'La percepción de IIBB tiene que ser mayor o igual a 0.',
            'currency_id.required' => 'Tenés que indicar la moneda.',
            'currency_id.numeric' => 'La moneda tiene que ser un valor numérico.',
            'currency_id.exists' => 'La moneda seleccionada no es válida.',
            'exchange_rate.required' => 'Tenés que ingresar el tipo de cambio.',
            'exchange_rate.decimal' => 'El tipo de cambio tiene que ser un valor decimal.',
            'exchange_rate.min' => 'Tenés que ingresar un tipo de cambio válido.',
            'apply_perception_rg5329.required' => 'El campo "Aplicar percepción RG 5329" es obligatorio.',
            'apply_perception_rg5329.boolean' => 'El campo "Aplicar percepción RG 5329" tiene que ser verdadero o falso.',
            'person_id.exists' => 'La persona seleccionada no existe.',
            'jurisdiction_id.required' => 'Tenés que indicar la jurisdicción cuando hay una percepción de IIBB.',
            'jurisdiction_id.exists' => 'La jurisdicción seleccionada no existe.',
            'jurisdiction_id.required_if' => 'Tenés que indicar la jurisdicción cuando hay una percepción de IIBB.',
        ];
    }

    /**
     * @inheritDoc
     */
    public function getAttributes(): array
    {
        return [
            'type' => 'Tipo de comprobante',
            'mode' => 'Modo',
            'total' => 'Monto',
            'type_concept' => 'Tipo de concepto',
            'receipt_date' => 'Fecha de emisión',
            'person_id' => 'Persona',
            'jurisdiction_id' => 'Jurisdicción',
            'exchange_rate' => 'Tipo de cambio',
            'vat_perception' => 'Percepción de IVA',
            'perception_iibb' => 'Percepción de IIBB',
            'amount_not_recorded' => 'Monto no registrado',
            'expiration_date' => 'Fecha de vencimiento',
            'number' => 'Número',
            'recipient_type' => 'Tipo de receptor',
            'document_type' => 'Tipo de documento',
            'document_number' => 'Número de documento',
            'currency_id' => 'Moneda',
            'apply_perception_rg5329' => 'Aplicar percepción RG 5329',
            'items' => 'Items',
            'taxes' => 'Impuestos',
            'sent' => 'Enviado',
            'sales_point_id' => 'Punto de venta',
            'id' => 'ID',
        ];
    }
}