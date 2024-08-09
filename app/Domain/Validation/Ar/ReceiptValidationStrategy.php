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
                Rule::exists('Comprobantes', 'IDComprobante')->where('IDUsuario', $this->userId),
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
                new CreditNoteRule($data['id']),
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
            'type_concept' => ['required', 'number'],
            'sent' => ['required', 'boolean'],
            'amount_not_recorded' => ['required', 'decimal:2', 'min:0',],
            'vat_perception' => ['required', 'decimal:2', 'min:0',],
            'perception_iibb' => ['required', 'decimal:2', 'min:0',],
            'currency_id' => ['required', 'numeric'],
            'exchange_rate' => ['required', 'decimal:2', 'min:0',],
            'apply_perception_rg5329' => ['required', 'boolean'],
            'total' => ['required', 'decimal:2', 'min:0',],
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
            'total.required' => 'El monto es obligatorio.',
            'type_concept.required' => 'El tipo de concepto es obligatorio.',
            'total.numeric' => 'El monto del comprobante debe ser un número.',
            'total.min' => 'No es posible emitir comprobantes de venta con un monto igual o menor a 0.',
            'exchange_rate.min' => 'Debe ingresar un tipo de cambio.',
            'person_id.exists' => 'El cliente/proveedor es inexistente',
            'expiration_date.after' => 'La fecha de vencimiento debe ser posterior a la fecha de emisión.',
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
        ];
    }
}