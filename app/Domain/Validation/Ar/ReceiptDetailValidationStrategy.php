<?php

namespace App\Domain\Validation\Ar;

use App\Domain\Validation\ReceiptValidationInterface;
use App\Enums\ReceiptTypeEnum;
use App\Providers\Addons\Facades\JWTAuth;
use App\Rules\DecimalValidation;
use App\Rules\Receipt\ValidateConceptParentRule;
use App\Rules\Receipt\ValidateStockRule;
use App\Rules\StrictNumeric;
use Illuminate\Validation\Rule;

class ReceiptDetailValidationStrategy implements ReceiptValidationInterface
{

    public function __construct(
        private readonly int $userId,
        private readonly int $unitPriceDecimalPlaces,
        private readonly int $stockDecimalPlaces
    )
    {
    }

    public function getRules(array $data = []): array
    {
        $minValue = $this->stockDecimalPlaces == 0 ? 1 : 1 / (10 ** $this->stockDecimalPlaces);
        return [
            "items" => [
                "required",
                "array",
            ],
            "items.*.id" => [
                "nullable",
                'min:1',
                'bail',
                "integer",
                Rule::exists('ComprobantesDetalle', 'IDDetalle')->where('IDUsuario', $this->userId),
            ],
            "items.*.receiptId" => [
                "nullable",
                'min:1',
                'bail',
                "integer",
                Rule::exists('Comprobantes', 'IDComprobante')->where('IDUsuario', $this->userId),
            ],
            "items.*.total" => [
                "required",
                "numeric",
                "min:{$minValue}",
                new DecimalValidation($this->stockDecimalPlaces),
                new StrictNumeric,
            ],
            "items.*.concept" => [
                "required",
                "string",
            ],
            "items.*.unitPrice" => [
                "required",
                "numeric",
                "decimal:0,{$this->unitPriceDecimalPlaces}",
                new StrictNumeric
            ],
            "items.*.iva" => [
                "required",
                "numeric",
                new StrictNumeric,
                'decimal:0,2',
                Rule::in(config('iva.ar')),
            ],
            "items.*.bonus" => [
                "nullable",
                "numeric",
                new StrictNumeric,
                'decimal:0,2',
            ],
            "items.*.conceptId" => [
                "nullable",
                "integer",
                'min:1',
                'bail',
                Rule::exists('Conceptos', 'IDConcepto')
                    ->where('Estado', 'A')
                    ->where('IDUsuario', $this->userId),
                new ValidateConceptParentRule,
                new ValidateStockRule($data),
            ],
            "items.*.subscriptionId" => [
                "nullable",
                "integer",
                'min:1',
                'bail',
                Rule::exists('Abonos', 'IDAbono')->where('IDUsuario', $this->userId),
            ],
            "items.*.accountPlanId" => [
                "nullable",
                "integer",
                'min:1',
                'bail',
                Rule::requiredIf(JWTAuth::accountPlan()),
                Rule::exists('PlanDeCuentas', 'IDPlanDeCuenta')->where('IDUsuario', $this->userId),
            ],
            "items.*.currencyId" => [
                "nullable",
                "integer",
                'min:1',
                'bail',
                Rule::exists('Monedas', 'IDMoneda')
                    ->where('IDUsuario', $this->userId)
                    ->where('Activa', 1),
            ],
            "items.*.categoryId" => [
                "nullable",
                "integer",
                'min:1',
                'bail',
                Rule::exists('Categorias', 'IDCategoria')
                    ->whereNotNull('IDPadre')
                    ->where('IDUsuario', $this->userId),
            ],
            "items.*.inventoryId" => [
                "nullable",
                "integer",
                'min:1',
                'bail',
                Rule::exists('Inventarios', 'IDInventario')->where('Activo', 1),
            ],
        ];
    }

    public function getMessages(): array
    {
        return [
            'items.required' => 'Tenés que ingresar al menos un detalle.',
            'items.array' => 'El campo :attribute tiene que ser un arreglo.',
            'items.*.id.integer' => 'El campo :attribute tiene que ser un número entero.',
            'items.*.id.exists' => 'El campo :attribute no existe.',
            'items.*.receiptId.required' => 'Tenés que ingresar el :attribute.',
            'items.*.receiptId.integer' => 'El campo :attribute tiene que ser un número entero.',
            'items.*.receiptId.exists' => 'El campo :attribute no existe.',
            'items.*.total.required' => 'Tenés que ingresar el :attribute.',
            'items.*.total.numeric' => 'El campo :attribute tiene que ser un número.',
            'items.*.concept.string' => 'El campo :attribute tiene que ser una cadena de texto.',
            'items.*.unitPrice.required' => 'Tenés que ingresar el :attribute.',
            'items.*.unitPrice.numeric' => 'El campo :attribute tiene que ser un número.',
            'items.*.iva.required' => 'Tenés que ingresar el :attribute.',
            'items.*.iva.numeric' => 'El campo :attribute tiene que ser un número.',
            'items.*.bonus.numeric' => 'El campo :attribute tiene que ser un número.',
            'items.*.conceptId.integer' => 'El campo :attribute tiene que ser un número entero.',
            'items.*.conceptId.exists' => 'El campo :attribute no existe.',
            'items.*.conceptId.App\\Rules\\Receipt\\ValidateConceptParentRule' => 'El :attribute no puede ser un concepto padre.',
            'items.*.subscriptionId.integer' => 'El campo :attribute tiene que ser un número entero.',
            'items.*.subscriptionId.exists' => 'El campo :attribute no existe.',
            'items.*.accountPlanId.integer' => 'El campo :attribute tiene que ser un número entero.',
            'items.*.accountPlanId.exists' => 'El campo :attribute no existe.',
            'items.*.currencyId.integer' => 'El campo :attribute tiene que ser un número entero.',
            'items.*.currencyId.exists' => 'El campo :attribute no existe.',
            'items.*.categoryId.integer' => 'El campo :attribute tiene que ser un número entero.',
            'items.*.categoryId.exists' => 'El campo :attribute no existe.',
            'items.*.inventoryId.integer' => 'El campo :attribute tiene que ser un número entero.',
            'items.*.inventoryId.exists' => 'El campo :attribute no existe.',
        ];
    }

    public function getAttributes(): array
    {
        return [
            'items.*.id' => 'ID del detalle',
            'items.*.receiptId' => 'ID del comprobante',
            'items.*.total' => 'cantidad',
            'items.*.concept' => 'concepto',
            'items.*.unitPrice' => 'precio unitario',
            'items.*.iva' => 'IVA',
            'items.*.bonus' => 'bonificación',
            'items.*.conceptId' => 'ID del concepto',
            'items.*.subscriptionId' => 'ID del abono',
            'items.*.accountPlanId' => 'ID del plan de cuenta',
            'items.*.currencyId' => 'ID de la moneda',
            'items.*.categoryId' => 'ID de la categoría',
            'items.*.inventoryId' => 'ID del inventario',
        ];
    }

    public function validateUserReceiptType(ReceiptTypeEnum $type): bool
    {
        return true;
    }
}