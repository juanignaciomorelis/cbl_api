<?php

namespace App\Domain\Validation\Ar;

use App\Domain\Strategy\ReceiptStrategyFactory;
use App\Domain\Validation\ReceiptValidationInterface;
use App\Enums\DocumentTypeEnum;
use App\Enums\ModeTypeEnum;
use App\Enums\ReceiptTypeEnum;
use App\Models\Usuario;
use App\Rules\Receipt\CheckCollectionAmount;
use App\Rules\Receipt\CheckReceiptAttributesRule;
use App\Rules\Receipt\CreditNoteRule;
use App\Rules\Receipt\DiscoveredLimitRule;
use App\Rules\Receipt\ExportInvoicePerceptionRule;
use App\Rules\Receipt\ExportInvoiceVatRule;
use App\Rules\Receipt\SequentialValidation;
use App\Rules\Receipt\ValidateAssociatedReceiptFormat;
use App\Rules\Receipt\ValidateAssociatedReceiptIssued;
use App\Rules\Receipt\ValidateAssociatedReceiptIssuedE;
use App\Rules\Receipt\ValidateAssociatedReceiptType;
use App\Rules\Receipt\ValidateCorrelative;
use App\Rules\Receipt\ValidClosedPeriod;
use App\Rules\Receipt\ValidDocumentNumber;
use App\Rules\Receipt\ValidInventory;
use App\Rules\Receipt\ValidJurisdiction;
use App\Rules\Receipt\ValidReceiptDate;
use App\Rules\Receipt\ValidReceiptNumberRule;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class ReceiptValidationStrategy implements ReceiptValidationInterface
{

    private ReceiptDetailValidationStrategy $receiptDetailValidation;

    private ReceiptTaxesValidationStrategy $receiptTaxesValidation;

    private array $data;

    public function __construct(
        private readonly Usuario $user,
        private readonly string $email,
        private readonly string $country,
        private readonly Carbon $planEndDate
    )
    {
        $this->receiptDetailValidation = new ReceiptDetailValidationStrategy;
        $this->receiptTaxesValidation = new ReceiptTaxesValidationStrategy;
    }

    /**
     * @inheritDoc
     * @throws \Throwable
     */
    public function getRules(array $data = []): array
    {
        $factory = ReceiptStrategyFactory::create($this->user, $this->email, $this->country, $this->planEndDate);

        $this->data = $data;
        $factory->setItems($data['items'] ?? []);
        $factory->setTaxes($data['taxes'] ?? []);

        $rules = [
            'id' => [
                'nullable',
                $this->getIdRule($data),
                new CheckCollectionAmount($factory->getTotal()),
                new SequentialValidation($this->user->IDUsuario, Arr::only($data, ['mode', 'sales_point_id', 'type', 'number', 'fceMiPYME'])),
            ],
            'sales_point_id' => $this->getSalesPointIdRule(),
            'sales_condition' => $this->getSalesConditionRule(),
            'sales_condition_id' => $this->getSalesConditionIdRule(),
            'type' => $this->getTypeRule($data),
            'recipient_type' => 'required',
            'document_type' => ['required', Rule::in(DocumentTypeEnum::values())],
            'document_number' => $this->getDocumentNumberRule($data),
            'mode' => ['required', Rule::in(ModeTypeEnum::values())],
            'receipt_date' => $this->getReceiptDateRule($data),
            'expiration_date' => ['required', 'date_format:d/m/Y', 'after:receipt_date'],
            'number' => $this->getNumberRule($data),
            'type_concept' => ['required', 'numeric'],
            'amount_not_recorded' => ['required', 'numeric', 'decimal:2', 'min:0'],
            'vat_perception' => ['required', 'numeric', 'decimal:2', 'min:0'],
            'perception_iibb' => ['required', 'numeric', 'decimal:2', 'min:0'],
            'currency_id' => ['required', 'numeric', 'exists:Monedas,IDMoneda'],
            'exchange_rate' => ['required', 'numeric', 'decimal:2', 'min:0'],
            'person_id' => $this->getPersonIdRule($data['id'] ?? null, $factory->getTotal(), $data['type'] ?? null),
            'jurisdiction_id' => $this->getJurisdictionIdRule($data),
            'associated_receipt_id' => 'nullable',
            'associated_receipt' => $this->getAssociatedReceiptRule($data),
            'inventory_id' => $this->getInventoryIdRule(),
            'sales_order_id' => [
                'nullable',
                'numeric',
                Rule::exists('OrdenVenta', 'IDOrdenVenta'),
            ],
            'budget_id' => [
                'nullable',
                'numeric',
                Rule::exists('Presupuestos', 'IDPresupuesto'),
            ],
        ];

        if (!empty($data['items'])) {
            $rules = array_merge($rules, $this->receiptDetailValidation->getRules($data['items']));
        }

        if (!empty($data['taxes']) && !in_array($data['type'], ReceiptTypeEnum::typeOfExport())) {
            $rules = array_merge($rules, $this->receiptTaxesValidation->getRules($data['taxes']));
        }

        return $rules;
    }

    /**
     * @inheritDoc
     */
    public function getMessages(): array
    {
        $messages = [
            'id.exists' => 'El :attribute informado no existe.',
            'id.App\\Rules\\Receipt\\SequentialValidation' => 'Ya existe un comprobante con el mismo numero cargado.',
            'sales_point_id.required' => 'El :attribute es obligatorio.',
            'sales_point_id.exists' => 'El :attribute no es válido.',
            'sales_condition.required_without' => 'La :attribute es obligatoria.',
            'sales_condition.string' => 'La :attribute tiene que ser una cadena de texto.',
            'sales_condition.exists' => 'La :attribute no se encuentra configurada.',
            'sales_condition_id.required_without' => 'La :attribute es obligatoria.',
            'sales_condition_id.numeric' => 'La :attribute tiene que ser un valor numérico.',
            'sales_condition_id.exists' => 'La :attribute no se encuentra configurada.',
            'type.required' => 'Tenés que indicar el :attribute.',
            'type.in' => 'El :attribute seleccionado no es válido.',
            'type.App\\Rules\\Receipt\\ExportInvoiceVatRule' => 'Los comprobantes de exportación estan exentos de IVA, por favor modifique el IVA de los productos.',
            'type.App\\Rules\\Receipt\\ExportInvoicePerceptionRule' => 'Los comprobantes de exportación estan exentos de percepciones, por favor modifique las percepciones de IVA e IIBB.',
            'type.App\\Rules\\Receipt\\CreditNoteRule' => 'No se puede guardar como nota de crédito porque tiene una cobranza asociada.',
            'recipient_type.required' => 'El :attribute es obligatorio.',
            'document_type.required' => 'Tenés que indicar el :attribute.',
            'document_type.in' => 'El :attribute seleccionado no es válido.',
            'document_number.required_with' => 'Tenés que :attribute de documento.',
            'document_number.numeric' => 'El :attribute tiene que ser un valor numérico.',
            'document_number.App\\Rules\\Receipt\\ValidDocumentNumber' => 'El :attribute no es válido.',
            'mode.required' => 'El :attribute es obligatorio.',
            'mode.in' => 'El :attribute seleccionado no es válido.',
            'receipt_date.required' => 'Tenés que ingresar la :attribute.',
            'receipt_date.date_format' => 'La :attribute tiene que estar en formato día/mes/año.',
            'receipt_date.App\\Rules\\Receipt\\ValidClosedPeriod' => 'No puede agregar ni modificar un comprobante que se encuentre en un periodo cerrado.',
            'receipt_date.App\\Rules\\Receipt\\ValidReceiptDate' => 'No puede agregar ni modificar un comprobante con fecha anterior a la fecha límite de carga. Revisa tu configuración desde Mi cuenta > Datos de mi empresa > Datos impositivos.',
            'expiration_date.required' => 'Tenés que ingresar la :attribute.',
            'expiration_date.date_format' => 'La :attribute tiene que estar en formato día/mes/año.',
            'expiration_date.after' => 'La :attribute tiene que ser posterior a la fecha de emisión.',
            'number.required' => 'Tenés que ingresar el :attribute.',
            'number.string' => 'El :attribute tiene que ser una cadena de texto.',
            'number.App\\Rules\\Receipt\\ValidateCorrelative' => 'Ya existe un comprobante con el mismo numero cargado.',
            'number.App\\Rules\\Receipt\\CheckReceiptAttributesRule' => 'Ya existe el tipo de comprobante y :attribute para el proveedor/Cliente seleccionado.',
            'number.App\\Rules\\Receipt\\ValidReceiptNumberRule' => 'Por favor, informe el :attribute.',
            'type_concept.required' => 'Tenés que ingresar el :attribute.',
            'type_concept.numeric' => 'El :attribute tiene que ser un valor numérico.',
            'amount_not_recorded.required' => 'Tenés que ingresar el :attribute.',
            'amount_not_recorded.decimal' => 'El :attribute tiene que ser un valor decimal.',
            'amount_not_recorded.min' => 'El :attribute tiene que ser mayor o igual a 0.',
            'vat_perception.required' => 'Tenés que ingresar la :attribute.',
            'vat_perception.decimal' => 'La :attribute tiene que ser un valor decimal.',
            'vat_perception.min' => 'La :attribute tiene que ser mayor o igual a 0.',
            'perception_iibb.required' => 'Tenés que ingresar la :attribute.',
            'perception_iibb.decimal' => 'La :attribute tiene que ser un valor decimal.',
            'perception_iibb.min' => 'La :attribute tiene que ser mayor o igual a 0.',
            'currency_id.required' => 'Tenés que indicar la :attribute.',
            'currency_id.numeric' => 'La :attribute tiene que ser un valor numérico.',
            'currency_id.exists' => 'La :attribute seleccionada no es válida.',
            'exchange_rate.required' => 'Tenés que ingresar el :attribute.',
            'exchange_rate.decimal' => 'El :attribute tiene que ser un valor decimal.',
            'exchange_rate.min' => 'El :attribute tiene que ser mayor o igual a 0.',
            'person_id.exists' => 'La :attribute seleccionada no existe.',
            'person_id.App\\Rules\\Receipt\\DiscoveredLimitRule' => 'El limite de descubierto ha sido superado.',
            'jurisdiction_id.required' => 'Tenés que indicar la :attribute cuando hay una percepción de IIBB.',
            'jurisdiction_id.exists' => 'La :attribute seleccionada no existe.',
            'jurisdiction_id.required_if' => 'Tenés que indicar la :attribute cuando hay una percepción de IIBB.',
            'jurisdiction_id.App\\Rules\\Receipt\\ValidJurisdiction' => 'Si informa la :attribute debe informar el IIBB.',
            'associated_receipt.string' => 'El :attribute tiene que ser una cadena de texto.',
            'associated_receipt.App\\Rules\\Receipt\\ValidateAssociatedReceiptFormat' => 'El formato del :attribute es incorrecto, debe ingresarlo de la siguiente manera: FCA 0001-00000001 o 0001-00000001.',
            'associated_receipt.App\\Rules\\Receipt\\ValidateAssociatedReceiptType' => 'El tipo del :attribute es incorrecto.',
            'associated_receipt.App\\Rules\\Receipt\\ValidateAssociatedReceiptIssued' => 'El :attribute :input NO se encuentra en el sistema.',
            'associated_receipt.App\\Rules\\Receipt\\ValidateAssociatedReceiptIssuedE' => 'El :attribute :input NO se encuentra emitido electrónicamente.',
            'inventory_id.exists' => 'El :attribute proporcionado no es válido.',
            'inventory_id.required' => 'Por favor, configure su :attribute principal',
            'sales_order_id.exists' => 'No existe una :attribute relacionada a la orden :input.',
            'budget_id.exists' => 'El :attribute seleccionado no existe.',
        ];

        if (!empty($this->data['items'])) {
            $messages = array_merge($messages, $this->receiptDetailValidation->getMessages());
        }

        if (!empty($this->data['taxes']) && !in_array($this->data['type'], ReceiptTypeEnum::typeOfExport())) {
            $messages = array_merge($messages, $this->receiptTaxesValidation->getMessages());
        }

        return $messages;
    }

    /**
     * @inheritDoc
     */
    public function getAttributes(): array
    {
        $attributes = [
            'type' => 'tipo de comprobante',
            'mode' => 'modo',
            'total' => 'monto',
            'type_concept' => 'tipo de concepto',
            'receipt_date' => 'fecha de emisión',
            'person_id' => 'persona',
            'jurisdiction_id' => 'jurisdicción',
            'exchange_rate' => 'tipo de cambio',
            'vat_perception' => 'percepción de IVA',
            'perception_iibb' => 'percepción de IIBB',
            'amount_not_recorded' => 'monto no registrado',
            'expiration_date' => 'fecha de vencimiento',
            'number' => 'número de comprobante',
            'recipient_type' => 'tipo de receptor',
            'document_type' => 'tipo de documento',
            'document_number' => 'número de documento',
            'currency_id' => 'moneda',
            'items' => 'items',
            'taxes' => 'impuestos',
            'sent' => 'enviado',
            'sales_point_id' => 'punto de venta',
            'id' => 'ID',
            'associated_receipt' => 'comprobante asociado',
            'inventory_id' => 'inventario',
            'sales_condition_id' => 'condición de venta',
            'sales_condition' => 'condición de venta',
            'sales_order_id' => 'orden de venta',
            'budget_id' => 'presupuesto',
        ];

        if (!empty($this->data['items'])) {
            $attributes = array_merge($attributes, $this->receiptDetailValidation->getAttributes());
        }

        if (!empty($this->data['taxes']) && !in_array($this->data['type'], ReceiptTypeEnum::typeOfExport())) {
            $attributes = array_merge($attributes, $this->receiptTaxesValidation->getAttributes());
        }

        return $attributes;
    }

    public function createExistsRule(string $table, string $column, array $conditions = [])
    {
        $rule = Rule::exists($table, $column);

        foreach ($conditions as $key => $value) {
            $rule->where($key, $value);
        }

        return $rule;
    }

    private function getIdRule(array $data): string
    {
        return (isset($data['id']) && $data['id'] != 0) ? $this->createExistsRule('Comprobantes', 'IDComprobante', ['IDUsuario' => $this->user->IDUsuario]) : 'nullable';
    }

    private function getSalesPointIdRule(): array
    {
        return [
            'required',
            $this->createExistsRule('PuntosDeVenta', 'IDPuntoVenta', ['IDUsuario' => $this->user->IDUsuario]),
        ];
    }

    private function getSalesConditionRule(): array
    {
        return [
            'required_without:sales_condition_id',
            'string',
            $this->createExistsRule('CondicionesVentas', 'Nombre', ['IDUsuario' => $this->user->IDUsuario]),
        ];
    }

    private function getSalesConditionIdRule(): array
    {
        return [
            'required_without:sales_condition',
            'numeric',
            $this->createExistsRule('CondicionesVentas', 'IDCondicionVenta', ['IDUsuario' => $this->user->IDUsuario]),
        ];
    }

    private function getTypeRule(array $data): array
    {
        return [
            'required',
            Rule::in(ReceiptTypeEnum::values()),
            new ExportInvoiceVatRule(Arr::only($data, ['items'])),
            new ExportInvoicePerceptionRule(Arr::only($data, ['vat_perception', 'perception_iibb'])),
            new CreditNoteRule($data['id'] ?? 0),
        ];
    }

    private function getDocumentNumberRule(array $data): array
    {
        return [
            'required_with:document_type',
            'numeric',
            new ValidDocumentNumber($this->country, Arr::get($data, 'document_type')),
        ];
    }

    private function getReceiptDateRule(array $data): array
    {
        return [
            'required',
            'date_format:d/m/Y',
            new ValidClosedPeriod($this->user->IDUsuario),
            new ValidReceiptDate($this->user->IDUsuario, $this->country, Arr::get($data, 'type')),
        ];
    }

    private function getNumberRule(array $data): array
    {
        return [
            'required',
            'string',
            new ValidateCorrelative(Arr::only($data, ['id', 'mode', 'sales_point_id',  'type', 'fceMiPYME'])),
            new ValidReceiptNumberRule($data['mode'] ?? null, $data['type'] ?? null),
            new CheckReceiptAttributesRule($data),
        ];
    }

    private function getPersonIdRule(?int $receiptId, float $total, ?string $type): array
    {
        return [
            'nullable',
            $this->createExistsRule('Personas', 'IDPersona')->where('IDUsuario', $this->user->IDUsuario),
            new DiscoveredLimitRule($this->user->IDUsuario, $this->country, $receiptId, $total, $type),
        ];
    }

    private function getJurisdictionIdRule(array $data): array
    {
        return [
            'nullable',
            'exists:Jurisdicciones,IDJurisdiccion',
            Rule::requiredIf(Arr::get($data, 'perception_iibb', 0) > 0),
            new ValidJurisdiction(Arr::get($data, 'perception_iibb', 0)),
        ];
    }

    private function getAssociatedReceiptRule(array $data): array
    {
        return [
            'nullable',
            'string',
            'bail',
            new ValidateAssociatedReceiptFormat,
            new ValidateAssociatedReceiptType($this->user->IDUsuario, $data),
            new ValidateAssociatedReceiptIssued($this->user->IDUsuario, $data),
            new ValidateAssociatedReceiptIssuedE($this->user->IDUsuario, $data),
        ];
    }

    private function getInventoryIdRule(): array
    {
        return [
            'required',
            $this->createExistsRule('Inventarios', 'IDInventario')->where('IDUsuario', $this->user->IDUsuario),
            new ValidInventory($this->user, $this->data['id'] ?? null, $this->data['items'] ?? [], $this->data['channel'] ?? null, $this->data['type'] ?? null),
        ];
    }
}