<?php

namespace App\Domain\Validation\Ar;

use App\Domain\DTO\InvoiceDTOInterface;
use App\Domain\Validation\ReceiptValidationInterface;
use App\Enums\ChannelEnum;
use App\Enums\DocumentTypeEnum;
use App\Enums\ModeTypeEnum;
use App\Enums\ReceiptTypeEnum;
use App\Exceptions\ContabiliumException;
use App\Exceptions\ValidationErrorProcessingException;
use App\Models\Receipt;
use App\Models\Usuario;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\InventariosRepository;
use App\Repositories\Mssql\ReceiptRepository;
use App\Repositories\Mssql\UserConfigRepository;
use App\Repositories\Mssql\UserRepository;
use App\Rules\ExistsBatch;
use App\Rules\Receipt\CheckCollectionAmount;
use App\Rules\Receipt\CheckReceiptAttributesRule;
use App\Rules\Receipt\CreditNoteRule;
use App\Rules\Receipt\CreditNoteTotalRule;
use App\Rules\Receipt\DiscoveredLimitRule;
use App\Rules\Receipt\ExportInvoicePerceptionRule;
use App\Rules\Receipt\ExportInvoiceVatRule;
use App\Rules\Receipt\HasEnabledInventory;
use App\Rules\Receipt\HasEnabledSalePoint;
use App\Rules\Receipt\NoCreditNoteAssociated;
use App\Rules\Receipt\NotParentConceptBatch;
use App\Rules\Receipt\ReceiptTypeAndModeValidatorRule;
use App\Rules\Receipt\ReceiptValidationRule;
use App\Rules\Receipt\ValidAdditionalUserRule;
use App\Rules\Receipt\ValidateAssociatedReceiptFormat;
use App\Rules\Receipt\ValidateAssociatedReceiptIssued;
use App\Rules\Receipt\ValidateAssociatedReceiptIssuedE;
use App\Rules\Receipt\ValidateAssociatedReceiptType;
use App\Rules\Receipt\ValidateCode;
use App\Rules\Receipt\ValidateCorrelative;
use App\Rules\Receipt\ValidateDocument;
use App\Rules\Receipt\ValidateFiveDaysAfterToday;
use App\Rules\Receipt\ValidateNCPartialRule;
use App\Rules\Receipt\ValidClosedPeriod;
use App\Rules\Receipt\ValidCUITRule;
use App\Rules\Receipt\ValidDocumentNumber;
use App\Rules\Receipt\ValidInventory;
use App\Rules\Receipt\ValidJurisdiction;
use App\Rules\Receipt\ValidReceiptDate;
use App\Rules\Receipt\ValidReceiptSequenceRule;
use App\Rules\StrictNumeric;
use App\Traits\AssociatedReceiptTrait;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ReceiptValidationStrategy implements ReceiptValidationInterface
{
    use AssociatedReceiptTrait;

    private ReceiptDetailValidationStrategy $receiptDetailValidation;

    private ReceiptTaxesValidationStrategy $receiptTaxesValidation;

    private array $data;

    public function __construct(
        private readonly Usuario     $user,
        private readonly string      $email,
        private readonly string      $country,
        private readonly bool        $isMultiCurrency,
        private ?InvoiceDTOInterface $invoiceDTO
    )
    {
        $this->receiptDetailValidation = new ReceiptDetailValidationStrategy(
            $this->user,
            UserConfigRepository::getQuantityDecimals(),
            UserConfigRepository::getStockDecimalCount()
        );
        $this->receiptTaxesValidation = new ReceiptTaxesValidationStrategy;
    }

    /**
     * @inheritDoc
     * @throws \Throwable
     */
    public function getRules(array $data = []): array
    {
        if (empty($data)) {
            return [];
        }

        $this->data = $data;
        $this->invoiceDTO->setItems($data['items'] ?? []);
        $this->invoiceDTO->setTaxes($data['taxes'] ?? []);

        throw_if(isset($data['id']) && !ctype_digit($data['id']), new ContabiliumException("RECEIPT_ID_MUST_BE_VALID_INTEGER"));

        $rules = [
            'id' => [
                'nullable',
                'integer',
                'min:1',
                'bail',
                $this->getIdRule(),
                new CheckCollectionAmount($this->invoiceDTO->getTotal()),
            ],
            'salePointId' => $this->getSalesPointIdRule(),
            'typeReceipt' => $this->getTypeRule($data),
            'mode' => ['required', Rule::in(ModeTypeEnum::values())],
            'createdAt' => $this->getReceiptDateRule($data),
            'expirationDate' => ['required', 'date_format:d/m/Y', 'after_or_equal:createdAt'],
            'number' => $this->getNumberRule($data),
            'currencyId' => [
                'required',
                'integer',
                $this->createExistsRule('Monedas', 'IDMoneda', ['IDUsuario' => $this->user->IDUsuario, "Activa" => 1]),
            ],
            'exchangeRate' => array_merge(
                [
                    'numeric',
                    Rule::requiredIf($this->isMultiCurrency)
                ],
                $this->isMultiCurrency ? [
                    'decimal:0,2',
                    new StrictNumeric,
                    'min:0'
                ] : [
                    'nullable',
                ],
            ),
            'personId' => $this->getPersonIdRule($data['id'] ?? null, $this->invoiceDTO->getTotal(), $data['typeReceipt'] ?? null),
            'saleCondition' => $this->getSalesConditionRule(),
            'saleConditionId' => $this->getSalesConditionIdRule(),
            'jurisdictionId' => $this->getJurisdictionIdRule($data),
            'associatedReceipt' => $this->getAssociatedReceiptRule($this->invoiceDTO, $data),
            'associatedReceiptId' => [
                $this->createExistsRule('Comprobantes', 'IDComprobante', ['IDUsuario' => $this->user->IDUsuario]),
                ...$this->getAssociatedReceiptRule($this->invoiceDTO, $data)
            ],
            'inventoryId' => $this->getInventoryIdRule(),
            'saleOrderId' => $this->getSaleOrderIdRule($data),
            'categoryId' => [
                'nullable',
                'integer',
                'min:1',
                'bail',
                $this->createExistsRule('Categorias', 'IDCategoria', ['IDUsuario' => $this->user->IDUsuario])
            ],
            'budgetId' => [
                'nullable',
                'integer',
                'min:1',
                'bail',
                $this->createExistsRule('Presupuestos', 'IDPresupuesto', ['IDUsuario' => $this->user->IDUsuario, 'Estado' => 'A'])
            ],
            'sellerId' => $this->getSellerIdRule(),
            'issue' => ['nullable', 'boolean'],
            'fceMiPYME' => ['nullable', 'bool'],
            'items' => ['array', 'min:1'],
        ];

        if (empty($data['personId'])) {
            $rules = array_merge($rules, $this->getPersonRule($this->user->IDUsuario, $data['person'] ?? []));
        }

        if (!empty($data['items'])) {
            $dataItems = [
                'items' => $data['items'],
                'id' => $data['id'] ?? null,
                'channel' => $data['channel'] ?? ChannelEnum::POS_WEB->value,
                'inventoryId' => $data['inventoryId'] ?? null,
                'saleOrderId' => $data['saleOrderId'] ?? null
            ];
            $rules = array_merge($rules, $this->receiptDetailValidation->getRules($dataItems));

            $itemRules = $rules['items'] ?? ['array'];
            if (!is_array($itemRules)) {
                $itemRules = [$itemRules];
            }

            $rules['items'] = array_merge($itemRules, [
                new ExistsBatch('Conceptos', 'IDConcepto', ['Estado' => 'A', 'IDUsuario' => $this->user->IDUsuario], 'conceptId'),
                new NotParentConceptBatch,
                new ExistsBatch('Categorias', 'IDCategoria', ['IDUsuario' => $this->user->IDUsuario], 'categoryId'),
                new ExistsBatch('Monedas', 'IDMoneda', ['IDUsuario' => $this->user->IDUsuario, 'Activa' => 1], 'currencyId'),
                new ExistsBatch('Inventarios', 'IDInventario', ['Activo' => 1], 'inventoryId'),
                new ExistsBatch('Abonos', 'IDAbono', ['IDUsuario' => $this->user->IDUsuario], 'subscriptionId'),
                new ExistsBatch('PlanDeCuentas', 'IDPlanDeCuenta', ['IDUsuario' => $this->user->IDUsuario], 'accountPlanId'),
            ]);
        }

        if (!empty($data['taxes']) && ReceiptTypeEnum::isTypeOfExport($data['typeReceipt'])) {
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
            'salePointId.required' => 'El :attribute es obligatorio.',
            'salePointId.exists' => 'El :attribute no es válido.',
            'salePointId.App\\Rules\\Receipt\\HasEnabledSalePoint' => 'No tienes permitido usar este :attribute.',
            'saleCondition.requiredWithout' => 'La :attribute es obligatoria.',
            'saleCondition.string' => 'La :attribute tiene que ser una cadena de texto.',
            'saleCondition.exists' => 'La :attribute no se encuentra configurada.',
            'saleConditionId.requiredWithout' => 'La :attribute es obligatoria.',
            'saleConditionId.numeric' => 'La :attribute tiene que ser un valor numérico.',
            'saleConditionId.exists' => 'La :attribute no se encuentra configurada.',
            'typeReceipt.required' => 'Tenés que indicar el :attribute.',
            'typeReceipt.in' => 'El :attribute seleccionado no es válido.',
            'typeReceipt.App\\Rules\\Receipt\\ExportInvoiceVatRule' => 'Los comprobantes de exportación estan exentos de IVA, por favor modifique el IVA de los productos.',
            'typeReceipt.App\\Rules\\Receipt\\ExportInvoicePerceptionRule' => 'Los comprobantes de exportación estan exentos de percepciones, por favor modifique las percepciones de IVA e IIBB.',
            'typeReceipt.App\\Rules\\Receipt\\CreditNoteRule' => 'No se puede guardar como nota de crédito porque tiene una cobranza asociada.',
            'typeReceipt.App\\Rules\\Receipt\\ReceiptValidationRule' => 'El tipo de comprobante seleccionado no es válido.',
            'recipientType.required' => 'El :attribute es obligatorio.',
            'documentNumber.requiredWith' => 'Tenés que :attribute de documento.',
            'documentNumber.numeric' => 'El :attribute tiene que ser un valor numérico.',
            'mode.required' => 'El :attribute es obligatorio.',
            'mode.in' => 'El :attribute seleccionado no es válido.',
            'createdAt.required' => 'Tenés que ingresar la :attribute.',
            'createdAt.dateFormat' => 'La :attribute tiene que estar en formato día/mes/año.',
            'createdAt.App\\Rules\\Receipt\\ValidClosedPeriod' => 'No puede agregar ni modificar un comprobante que se encuentre en un periodo cerrado.',
            'createdAt.App\\Rules\\Receipt\\ValidReceiptDate' => 'No puede agregar ni modificar un comprobante con fecha anterior a la fecha límite de carga. Revisa tu configuración desde Mi cuenta > Datos de mi empresa > Datos impositivos.',
            'createdAt.App\\Rules\\Receipt\\ValidateFiveDaysAfterToday' => 'Solo puede facturar hasta 5 días después de la fecha actual.',
            'createdAt.App\\Rules\\Receipt\\ValidReceiptSequenceRule' => 'No se puede emitir un comprobante con fecha anterior al último comprobante emitido.',
            'expirationDate.required' => 'Tenés que ingresar la :attribute.',
            'expirationDate.dateFormat' => 'La :attribute tiene que estar en formato día/mes/año.',
            'expirationDate.after_or_equal' => 'La :attribute tiene debe ser igual o posterior a la fecha de emisión.',
            'number.required' => 'Tenés que ingresar el :attribute.',
            'number.string' => 'El :attribute tiene que ser una cadena de texto.',
            'number.digits' => 'El :attribute tiene que tener 8 dígitos.',
            'number.gt' => 'El :attribute tiene que ser mayor a 0.',
            'number.App\\Rules\\Receipt\\ValidateCorrelative' => 'Ya existe un comprobante con el mismo número cargado.',
            'number.App\\Rules\\Receipt\\CheckReceiptAttributesRule' => 'Ya existe el tipo de comprobante y :attribute.',
            'number.App\\Rules\\Receipt\\ReceiptTypeAndModeValidatorRule' => 'Por favor, informe el :attribute.',
            'typeConcept.numeric' => 'El :attribute tiene que ser un valor numérico.',
            'amountNotRecorded.required' => 'Tenés que ingresar el :attribute.',
            'amountNotRecorded.decimal' => 'El :attribute tiene que ser un valor decimal.',
            'amountNotRecorded.min' => 'El :attribute tiene que ser mayor o igual a 0.',
            'ivaPerception.required' => 'Tenés que ingresar la :attribute.',
            'ivaPerception.decimal' => 'La :attribute tiene que ser un valor decimal.',
            'ivaPerception.min' => 'La :attribute tiene que ser mayor o igual a 0.',
            'perceptionIIBB.required' => 'Tenés que ingresar la :attribute.',
            'perceptionIIBB.decimal' => 'La :attribute tiene que ser un valor decimal.',
            'perceptionIIBB.min' => 'La :attribute tiene que ser mayor o igual a 0.',
            'currencyId.required' => 'Tenés que indicar la :attribute.',
            'currencyId.numeric' => 'La :attribute tiene que ser un valor numérico.',
            'currencyId.exists' => 'La :attribute seleccionada no es válida.',
            'exchangeRate.required' => 'Tenés que ingresar el :attribute.',
            'exchangeRate.decimal' => 'El :attribute tiene que ser un valor decimal.',
            'exchangeRate.min' => 'El :attribute tiene que ser mayor o igual a 0.',
            'personId.exists' => 'La :attribute seleccionada no existe.',
            'personId.App\\Rules\\Receipt\\DiscoveredLimitRule' => 'El límite de descubierto ha sido superado.',
            'jurisdictionId.required' => 'Tenés que indicar la :attribute cuando hay una percepción de IIBB.',
            'jurisdictionId.exists' => 'La :attribute seleccionada no existe.',
            'jurisdictionId.requiredIf' => 'Tenés que indicar la :attribute cuando hay una percepción de IIBB.',
            'jurisdictionId.App\\Rules\\Receipt\\ValidJurisdiction' => 'Si informa la :attribute debe informar el IIBB.',
            'associatedReceipt.string' => 'El :attribute tiene que ser una cadena de texto.',
            'associatedReceipt.App\\Rules\\Receipt\\ValidateAssociatedReceiptFormat' => 'El formato del :attribute es incorrecto, debe ingresarlo de la siguiente manera: FCA 0001-00000001 o 0001-00000001.',
            'associatedReceipt.App\\Rules\\Receipt\\ValidateAssociatedReceiptType' => 'El tipo de :attribute es incorrecto.',
            'associatedReceipt.App\\Rules\\Receipt\\ValidateAssociatedReceiptIssued' => 'El :attribute :input no se encuentra en el sistema.',
            'associatedReceipt.App\\Rules\\Receipt\\ValidateAssociatedReceiptIssuedE' => 'El :attribute :input no se encuentra emitido electrónicamente.',
            'associatedReceipt.App\\Rules\\Receipt\\CreditNoteTotalRule' => 'El total de la nota de crédito debe ser menor o igual al del comprobante.',
            'associatedReceipt.App\\Rules\\Receipt\\ValidateNCPartialRule' => 'La suma de todas las nota de crédito debe ser menor o igual al del comprobante original.',
            'associatedReceipt.App\\Rules\\Receipt\\NoCreditNoteAssociated' => 'Lo sentimos! Ya existe una nota de crédito para este comprobante.',
            'inventoryId.exists' => 'El :attribute proporcionado no es válido.',
            'inventoryId.required' => 'Por favor, configure su :attribute principal',
            'inventoryId.App\\Rules\\Receipt\\HasEnabledInventory' => 'No tienes permiso para usar el :attribute seleccionado.',
            'saleOrderId.exists' => 'La :attribute no es válida para facturar',
            'budgetId.exists' => 'El :attribute seleccionado no existe.',
            'sellerId.App\\Rules\\Receipt\\ValidAdditionalUserRule' => 'El vendedor seleccionado no es válido.',
            'sellerId.App\\Rules\\Receipt\\NotAnotherSellerRule' => 'No tenes permitido seleccionar a un vendedor.',
            'person.documentType.required' => 'Tenés que indicar el :attribute.',
            'person.documentType.in' => 'El :attribute seleccionado no es válido.',
            'person.documentNumber.App\\Rules\\Receipt\\ValidDocumentNumber' => 'El :attribute no es válido.',
            'person.documentNumber.App\\Rules\\Receipt\\ValidCUITRule' => 'El CUIT ingresado ya se encuentra registrado.',
            'person.documentNumber.App\\Rules\\Receipt\\ValidateDocument' => 'El cliente ya se encuentra registrado.',
            'person.type.required' => 'Tenés que indicar el tipo de :attribute.',
            'person.type.string' => 'El tipo de :attribute tiene que ser una cadena de texto.',
            'person.type.in' => 'El tipo de :attribute seleccionado no es válido.',
            'person.socialReason.string' => 'La :attribute tiene que ser una cadena de texto.',
            'person.fantasyName.string' => 'El :attribute tiene que ser una cadena de texto.',
            'person.ivaCondition.required' => 'Tenés que indicar la :attribute.',
            'person.ivaCondition.string' => 'La :attribute tiene que ser una cadena de texto.',
            'person.personality.string' => 'La :attribute tiene que ser una cadena de texto.',
            'person.phone.string' => 'El :attribute tiene que ser una cadena de texto.',
            'person.phone.max' => 'El :attribute no puede superar los 50 caracteres.',
            'person.observations.string' => 'Las :attribute tienen que ser una cadena de texto.',
            'person.code.string' => 'El :attribute tiene que ser una cadena de texto.',
            'person.countryId.numeric' => 'El :attribute tiene que ser un valor numérico.',
            'person.provinceId.numeric' => 'El :attribute tiene que ser un valor numérico.',
            'person.cityId.numeric' => 'El :attribute tiene que ser un valor numérico.',
            'person.address.string' => 'El :attribute tiene que ser una cadena de texto.',
            'person.floor.string' => 'El :attribute tiene que ser una cadena de texto.',
            'person.postalCode.string' => 'El :attribute tiene que ser una cadena de texto.',
            'person.priceListId.numeric' => 'La :attribute tiene que ser un valor numérico.',
            'person.exemptRetIIBB.boolean' => 'El :attribute tiene que ser un valor booleano.',
            'person.exemptPerIIBB.boolean' => 'El :attribute tiene que ser un valor booleano.',
            'person.exemptRetIIBBArba.boolean' => 'El :attribute tiene que ser un valor booleano.',
            'person.exemptPerIIBBArba.boolean' => 'El :attribute tiene que ser un valor booleano.',
            'person.discoveredLimit.decimal' => 'El :attribute tiene que ser un valor decimal.',
            'person.earningsSituation.string' => 'La :attribute tiene que ser una cadena de texto.',
            'person.defEarningsRegime.string' => 'El :attribute tiene que ser una cadena de texto.',
        ];

        if (!empty($this->data['items'])) {
            $messages = array_merge($messages, $this->receiptDetailValidation->getMessages());
        }

        if (!empty($this->data['taxes']) && ReceiptTypeEnum::isTypeOfExport($this->data['typeReceipt'])) {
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
            'typeReceipt' => 'tipo de comprobante',
            'mode' => 'modo',
            'total' => 'monto',
            'typeConcept' => 'tipo de concepto',
            'createdAt' => 'fecha de emisión',
            'personId' => 'persona',
            'jurisdictionId' => 'jurisdicción',
            'exchangeRate' => 'tipo de cambio',
            'ivaPerception' => 'percepción de IVA',
            'perceptionIIBB' => 'percepción de IIBB',
            'amountNotRecorded' => 'monto no registrado',
            'expirationDate' => 'fecha de vencimiento',
            'number' => 'número de comprobante',
            'recipientType' => 'tipo de receptor',
            'person.documentType' => 'tipo de documento',
            'person.documentNumber' => 'número de documento',
            'currencyId' => 'moneda',
            'items' => 'items',
            'taxes' => 'impuestos',
            'sent' => 'enviado',
            'salePointId' => 'punto de venta',
            'id' => 'ID',
            'associatedReceipt' => 'comprobante asociado',
            'associatedReceiptId' => 'comprobante asociado',
            'inventoryId' => 'inventario',
            'saleConditionId' => 'condición de venta',
            'saleCondition' => 'condición de venta',
            'saleOrderId' => 'orden de venta',
            'budgetId' => 'presupuesto',
            'sellerId' => 'vendedor',
            'person.additionalUserId' => 'usuario adicional',
            'person.type' => 'tipo de persona',
            'person.socialReason' => 'razón social',
            'person.fantasyName' => 'nombre de fantasía',
            'person.ivaCondition' => 'condición de IVA',
            'person.personality' => 'personería',
            'person.phone' => 'teléfono',
            'person.observations' => 'observaciones',
            'person.code' => 'código',
            'person.countryId' => 'país',
            'person.provinceId' => 'provincia',
            'person.cityId' => 'ciudad',
            'person.address' => 'domicilio',
            'person.floor' => 'piso/depto',
            'person.postalCode' => 'código postal',
            'person.priceListId' => 'lista de precios',
            'person.exemptRetIIBB' => 'exento retención IIBB',
            'person.exemptPerIIBB' => 'exento percepción IIBB',
            'person.exemptRetIIBBArba' => 'exento retención IIBB ARBA',
            'person.exemptPerIIBBArba' => 'exento percepción IIBB ARBA',
            'person.discoveredLimit' => 'límite descubierto',
            'person.earningsSituation' => 'situación ganancias',
            'person.defEarningsRegime' => 'régimen ganancias',
        ];

        if (!empty($this->data['items'])) {
            $attributes = array_merge($attributes, $this->receiptDetailValidation->getAttributes());
        }

        if (!empty($this->data['taxes']) && ReceiptTypeEnum::isTypeOfExport($this->data['typeReceipt'])) {
            $attributes = array_merge($attributes, $this->receiptTaxesValidation->getAttributes());
        }

        return $attributes;
    }

    public function validateUserReceiptType(ReceiptTypeEnum $type): bool
    {
        return $this->user->canAccessReceiptType($type);
    }

    /**
     * Prepara los datos del formulario para la validación.
     *
     * @param FormRequest $request
     * @return void
     */
    public function prepareForValidation(FormRequest $request): void
    {
        if ($request->isMethod('PUT')) {
            $request->merge(['id' => $request->route('receipt')]);
        }

        $request->merge($this->getMergedFields($request));

        $this->mergePersonFields($request);

        $this->receiptDetailValidation->prepareForValidation($request);
        $this->receiptTaxesValidation->prepareForValidation($request);
    }

    /**
     * @inheritDoc
     */
    public function authorize(FormRequest $request): bool
    {
        if ($request->isMethod('PUT')) {
            $receipt = resolve(ReceiptRepository::class)->getReceiptsById((int)$request->route('receipt'));
            return !($receipt && !empty($receipt->FechaCAE));
        }

        return true;
    }

    /**
     * @inheritDoc
     */
    public function passedValidation(FormRequest $request): void
    {
        // Construir el payload DESPUÉS de las validaciones
        if ($this->invoiceDTO instanceof \App\Domain\DTO\Ar\Invoice\InvoiceDTO) {
            $this->invoiceDTO->buildPayload();
        }

        if ($this->invoiceDTO->getTotal() <= 0) {
            $validator = Validator::make(
                ['total' => $this->invoiceDTO->getTotal()],
                ['total' => 'numeric|min:0.01'],
                ['total.min' => 'The total amount of the invoice must be greater than zero.']
            );

            if ($validator->fails()) {
                throw new ValidationErrorProcessingException($validator);
            }
        }

        if (!JWTAuth::isAditional()) {
            $this->invoiceDTO->setInventoryId($request->input('inventoryId') ?? resolve(InventariosRepository::class)->getInventoryByUserAndDefault($this->user->IDUsuario));
        }
    }

    public function setDto(InvoiceDTOInterface $dto): void
    {
        $this->invoiceDTO = $dto;
    }

    private function getMergedFields(FormRequest $request): array
    {
        return [
            'originalInventoryId' => $request->input('inventoryId'),
            'issue' => $request->input('issue', false),
            'saleOrderId' => $request->input('saleOrderId') === 0 ? null : $request->input('saleOrderId'),
            'jurisdictionId' => $request->input('jurisdictionId') === 0 ? null : $request->input('jurisdictionId'),
            'sellerId' => $request->input('sellerId') === 0 ? null : $request->input('sellerId'),
            'typeReceipt' => strtoupper($request->input('typeReceipt')),
            'mode' => !$request->has('mode') && ReceiptTypeEnum::isCotOrNct($request->input('typeReceipt'))
                ? "O"
                : strtoupper($request->input('mode')),
            'exchangeRate' => is_string($request->input('exchangeRate')) ? (float)$request->input('exchangeRate') : $request->input('exchangeRate'),
            'fceMiPYME' => $request->input('fceMiPYME', false),
            'channel' => $request->input('channel') ?? ChannelEnum::POS_WEB->value,
        ];
    }

    private function mergePersonFields(FormRequest $request): void
    {
        if ($request->has('personId')) {
            $request->merge([
                'person.documentType' => $this->invoiceDTO->getPerson()?->TipoDocumento,
                'person.documentNumber' => $this->invoiceDTO->getPerson()?->NumeroDocumento,
            ]);
        } else {
            $request->merge([
                'person.documentType' => strtoupper($request->input('person.documentType')),
            ]);
        }
    }

    private function createExistsRule(string $table, string $column, array $conditions = []): \Illuminate\Validation\Rules\Exists
    {
        $rule = Rule::exists($table, $column);

        foreach ($conditions as $key => $value) {
            $rule->where($key, $value);
        }

        return $rule;
    }

    private function getSaleOrderIdRule($data): array
    {
        $rule = [
            'nullable',
            'integer',
            'min:1',
            'bail',
        ];

        if (empty($this->data['saleIntegrationId'])) {
            $rule = [
                ...$rule,
                $this->createExistsRule('OrdenVenta', 'IDOrdenVenta', [
                    //'IDUsuario' => $this->user->IDUsuario,
                    'IDInventario' => $data['inventoryId'] ?? null,
                    //'IDPersonaComprador' => $data['personId'],
                    'Estado' => 'Pendiente'
                ])
            ];
        }

        return $rule;
    }

    private function getSellerIdRule(): array
    {
        return  [
            'nullable',
            'integer',
            'min:1',
            'bail',
            new ValidAdditionalUserRule($this->user->IDUsuario, $this->data['id']  ?? null),
        ];
    }

    private function getIdRule(): ?string
    {
        if (empty($this->data['id'] ?? null)) {
            return null;
        }
        return $this->createExistsRule('Comprobantes', 'IDComprobante', ['IDUsuario' => $this->user->IDUsuario]);
    }

    private function getSalesPointIdRule(): array
    {
        $rule = [
            'required',
            'integer',
            $this->createExistsRule('PuntosDeVenta', 'IDPuntoVenta', ['IDUsuario' => $this->user->IDUsuario])
                ->whereNull('FechaBaja'),
        ];

        if (JWTAuth::isAditional()) {
           return [
                ...$rule,
                new HasEnabledSalePoint(JWTAuth::aditionalId(), $this->country),
            ];
        }

        return $rule;
    }

    private function getSalesConditionRule(): array
    {
        return [
            'required_without:saleConditionId',
            'string',
            $this->createExistsRule('CondicionesVentas', 'Nombre', ['IDUsuario' => $this->user->IDUsuario, 'Activa' => 1]),
        ];
    }

    private function getSalesConditionIdRule(): array
    {
        return [
            'required_without:saleCondition',
            'integer',
            $this->createExistsRule('CondicionesVentas', 'IDCondicionVenta', ['IDUsuario' => $this->user->IDUsuario, 'Activa' => 1]),
        ];
    }

    private function getTypeRule(array $data): array
    {
        $personVatCondition = empty($data['personId']) || !ctype_digit($data['personId'])
            ? Arr::get($data, 'person.ivaCondition')
            : $this->invoiceDTO->getPerson()?->CondicionIva;
        return [
            'required',
            'bail',
            Rule::in(ReceiptTypeEnum::values()),
            new ReceiptValidationRule($this->user->CondicionIva, $personVatCondition),
            new ExportInvoiceVatRule($data['items'] ?? []),
            new ExportInvoicePerceptionRule(Arr::only($data, ['ivaPerception', 'perceptionIIBB'])),
            new CreditNoteRule($data['id'] ?? null),
        ];
    }

    private function getDocumentNumberRule(array $data): array
    {
        $personId = $data['personId'] ?? null;

        return [
            Rule::requiredIf(empty($personId)),
            empty($personId) ? 'required_with:person.documentType' : null,
            'numeric',
            new ValidDocumentNumber($this->country, Arr::get($data, 'person.documentType')),
            new ValidCUITRule($data['personId'] ?? null, Arr::get($data, 'person.documentType')),
            new ValidateDocument($data['personId'] ?? null, Arr::get($data, 'person.documentType'), Arr::get($data, 'person.ivaCondition')),
        ];
    }

    private function getReceiptDateRule(array $data): array
    {
        return [
            'required',
            'date_format:d/m/Y',
            'bail',
            new ValidateFiveDaysAfterToday,
            new ValidClosedPeriod($this->user->IDUsuario),
            new ValidReceiptDate($this->user?->FechaLimiteCarga, Arr::get($data, 'typeReceipt')),
            new ValidReceiptSequenceRule($data['typeReceipt'] ?? null, $data['salePointId'] ?? null, $data['issue'] ?? false),
        ];
    }

    private function getNumberRule(array $data): array
    {
        if (ModeTypeEnum::E->equals($data['mode'] ?? null)) {
            return [];
        }

        $rule = [
            'nullable',
            'numeric',
            'bail',
            new ValidateCorrelative($this->user->IDUsuario, Arr::only($data, ['id', 'mode', 'salePointId', 'typeReceipt', 'fceMiPYME'])),
            new ReceiptTypeAndModeValidatorRule($data['mode'] ?? null, $data['typeReceipt'] ?? null),
            new CheckReceiptAttributesRule($data),
        ];

        if (!ReceiptTypeEnum::isCotOrNct($data['typeReceipt'] ?? null)) {
            $rule = [
                'digits:8',
                'gt:0',
                ...$rule,
            ];
        }

        return $rule;
    }

    private function getPersonIdRule(?int $receiptId, float $total, ?string $type): array
    {
        if (!empty($this->data['personId'])) {
            return [
                'required',
                'integer',
                $this->createExistsRule('Personas', 'IDPersona', ['IDUsuario' => $this->user->IDUsuario]),
                new DiscoveredLimitRule($receiptId, $total, $type),
            ];
        }
        return [];
    }

    private function getJurisdictionIdRule(array $data): array
    {
        return [
            'nullable',
            'integer',
            'bail',
            $this->createExistsRule('Jurisdicciones', 'IDJurisdiccion'),
            Rule::requiredIf(Arr::get($data, 'perceptionIIBB', 0) > 0),
            new ValidJurisdiction(Arr::get($data, 'perceptionIIBB', 0)),
        ];
    }

    private function getAssociatedReceiptRule(InvoiceDTOInterface $invoiceDTO, array $data): array
    {
        $isRequired = ReceiptTypeEnum::isCreditNote($data['typeReceipt'] ?? null) || ReceiptTypeEnum::isDebitNote($data['typeReceipt'] ?? null);

        return [
            'nullable',
            'string',
            'bail',
            //Rule::requiredIf($isRequired),
            ...$this->getConditionalRules($isRequired, $invoiceDTO, $data),
        ];
    }

    private function getInventoryIdRule(): array
    {
        $rule = [
            Rule::requiredIf(JWTAuth::isAditional()),
            'integer',
            'bail',
            $this->createExistsRule('Inventarios', 'IDInventario', ['IDUsuario' => $this->user->IDUsuario, 'Activo' => 1]),
            new ValidInventory($this->user, $this->data['id'] ?? null, $this->data['items'] ?? [], $this->data['channel'] ?? null, $this->data['typeReceipt'] ?? null, !empty($this->data['saleOrderId'])),
        ];

        if (JWTAuth::isAditional()) {
            return [
                ...$rule,
                new HasEnabledInventory(JWTAuth::aditionalId(), $this->country),
            ];
        }

        return $rule;
    }

    private function getPersonRule(int $userId, array $data): array
    {
        $isRetentionAgent = resolve(UserRepository::class)->isRetentionAgent($userId);
        return [
            'person.documentType' => [
                Rule::requiredIf(empty($data['personId'])),
                Rule::in(DocumentTypeEnum::values())
            ],
            'person.documentNumber' => $this->getDocumentNumberRule($data),
            'person.additionalUserId' => 'nullable|integer',
            'person.type' => 'required|string|in:C,P,O',
            'person.socialReason' => 'nullable|string',
            'person.fantasyName' => 'nullable|string',
            'person.ivaCondition' => 'required|string',
            'person.personality' => 'nullable|string',
            'person.phone' => 'nullable|string|max:50',
            'person.observations' => 'nullable|string',
            'person.code' => [
                'nullable',
                'string',
                new ValidateCode($userId, Arr::get($data, 'typeReceipt')),
            ],
            'person.countryId' => 'nullable|integer',
            'person.provinceId' => 'nullable|integer',
            'person.cityId' => 'nullable|integer',
            'person.address' => 'nullable|string|max:100',
            'person.floor' => 'nullable|string|max:10',
            'person.postalCode' => 'nullable|string|max:10',
            'person.priceListId' => 'nullable|integer',
            'person.exemptRetIIBB' => 'nullable|boolean',
            'person.exemptPerIIBB' => 'nullable|boolean',
            'person.exemptRetIIBBArba' => 'nullable|boolean',
            'person.exemptPerIIBBArba' => 'nullable|boolean',
            'person.discoveredLimit' => 'nullable|numeric',

            // Additional conditional rules
            'person.earningsSituation' => $isRetentionAgent ? 'nullable|string' : '',
            'person.defEarningsRegime' => $isRetentionAgent ? 'nullable|string' : '',
        ];
    }

    /**
     * Obtiene las reglas condicionales basadas en el resultado del requiredIf.
     *
     * @param bool $isRequired
     * @param InvoiceDTOInterface $invoiceDTO
     * @param array $data
     * @return array
     */
    private function getConditionalRules(bool $isRequired, InvoiceDTOInterface $invoiceDTO, array $data): array
    {
        if (!$isRequired) {
            return [];
        }

        $receipt = null;
        $rules = [];
        if (!isset($data['associatedReceiptId'])) {
            $receiptSpaces = $this->getAssociatedReceiptSpace($data['associatedReceipt'] ?? '');
            $receiptHyphenForValue = $this->getAssociatedReceiptHyphen($data['associatedReceipt'] ?? '');

            if ($this->checkReceiptSpacesAndHyphens($receiptSpaces, $receiptHyphenForValue)) {
                list($point, $number) = $this->extractPointAndNumber($receiptSpaces, $receiptHyphenForValue);
                $receipt = $this->findReceiptByTypes($point, $number);
            }

            $rules = [
                new ValidateAssociatedReceiptFormat,
                new ValidateAssociatedReceiptType($data),
                new ValidateAssociatedReceiptIssued($receipt),
                new ValidateAssociatedReceiptIssuedE($receipt),
            ];
        } else {
            $receipt = resolve(ReceiptRepository::class)->getReceiptsById($data['associatedReceiptId']);
        }

        $associatedNC = resolve(ReceiptRepository::class)->associatedNCReceipts(
            isset($data['id']) ? (int)$data['id'] : null,
            $receipt?->IDComprobante
        );

        return [
            ...$rules,
            new CreditNoteTotalRule($data['currencyId'] ?? null, $invoiceDTO, $receipt),
            new ValidateNCPartialRule($associatedNC, $invoiceDTO, $receipt),
            new NoCreditNoteAssociated($associatedNC, $invoiceDTO, $receipt),
        ];
    }


    /**
     * @param string $point
     * @param string $number
     * @return ?Receipt
     */
    private function findReceiptByTypes(string $point, string $number): ?Receipt
    {
        return resolve(ReceiptRepository::class)->findReceiptByTypes(
            $this->data['personId'],
            intval($point),
            intval($number),
            $this->getReceiptType($this->data['typeReceipt'])
        );
    }
}
