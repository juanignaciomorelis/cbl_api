<?php

namespace App\Domain\Validation\Ar;

use App\Domain\Validation\ReceiptValidationInterface;
use App\Rules\Receipt\CreditNoteRule;
use App\Rules\Receipt\ExportInvoiceRule;
use App\Rules\Receipt\SequentialValidation;
use App\Rules\Receipt\ValidClosedPeriod;
use App\Rules\Receipt\ValidJurisdiction;
use App\Rules\Receipt\ValidReceiptDate;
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
                $data['id'] != 0 ? Rule::exists('Comprobantes', 'IDComprobante')->where('IDUsuario', $this->userId) : 'nullable',
                //new CheckCollectionAmount($data['total']),
                new SequentialValidation($this->userId, $data['mode'], $data['sales_point_id'], $data['type'], $data['number'], $data['fceMiPYME']),
            ],
            'sales_point_id' => [
                'required',
                Rule::exists('PuntosDeVenta', 'IDPuntoVenta')->where('IDUsuario', $this->userId),
            ],
            'type' => [
                'required',
                Rule::in(['FCA', 'FCB', 'FCC', 'FCE', 'FCM', 'NCA', 'NCB', 'NCC', 'NCE', 'NCM', 'NCT', 'NDA', 'NDB', 'NDC', 'NDE', 'NDM', 'RCA', 'RCB', 'RCC', 'SIN', 'COT', 'PRE']),
                new ExportInvoiceRule($data['vat_perception'], $data['perception_iibb'], $data['items'] ?? []),
                new CreditNoteRule($data['id'] ?? null),
            ],
            'recipient_type' => 'required',
            'document_type' => ['required', Rule::in(['CUIT', 'DNI',])],
            'document_number' => ['required', 'numeric', 'digits_between:7,11'],
            'mode' => ['required', Rule::in(['E', 'T', 'O',])],
            'receipt_date' => [
                'required',
                'date_format:d/m/Y',
                new ValidClosedPeriod($this->userId),
                new ValidReceiptDate($this->userId, $this->country, $data['type'])
            ],
            'expiration_date' => ['required', 'date_format:d/m/Y', 'after:receipt_date'],
            'number' => ['required', 'string'],
            'type_concept' => ['required', 'numeric'],
            'sent' => ['required', 'boolean'],
            'amount_not_recorded' => ['required', 'decimal:2', 'min:0',],
            'vat_perception' => ['required', 'decimal:2', 'min:0',],
            'perception_iibb' => ['required', 'decimal:2', 'min:0',],
            'currency_id' => ['required', 'numeric'],
            'exchange_rate' => ['required', 'decimal:2', 'min:0',],
            'apply_perception_rg5329' => ['required', 'boolean'],
            'person_id' => [
                'sometimes',
                Rule::exists('Personas', 'IDPersona')->where('IDUsuario', $this->userId),
            ],
            'jurisdiction_id' => [
                'nullable',
                'exists:Jurisdicciones,IDJurisdiccion',
                Rule::requiredIf($data['perception_iibb'] > 0),
                new ValidJurisdiction($data['perception_iibb']),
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
            'id.exists' => 'El ID informado es inexistente.',
            'type.required' => 'El tipo de comprobante es obligatorio.',
            'mode.required' => 'El modo es obligatorio.',
            'type_concept.required' => 'El tipo de concepto es obligatorio.',
            'person_id.exists' => 'El cliente/proveedor es inexistente',
            'expiration_date.after' => 'La fecha de vencimiento debe ser posterior a la fecha de emisión.',
            'amount_not_recorded.min' => 'El monto no registrado debe ser mayor o igual a 0.',
            'amount_not_recorded.decimal' => 'El monto no registrado debe ser un número decimal.',
            'vat_perception.decimal' => 'La percepción de IVA debe ser un número decimal.',
            'vat_perception.min' => 'La percepción de IVA debe ser mayor o igual a 0.',
            'perception_iibb.decimal' => 'La percepción de IIBB debe ser un número decimal.',
            'perception_iibb.min' => 'La percepción de IIBB debe ser mayor o igual a 0.',
            'exchange_rate.decimal' => 'El tipo de cambio debe ser un número decimal.',
            'exchange_rate.min' => 'Debe ingresar un tipo de cambio.',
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