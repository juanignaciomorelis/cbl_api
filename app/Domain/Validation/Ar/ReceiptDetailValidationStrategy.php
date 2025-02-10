<?php

namespace App\Domain\Validation\Ar;

use App\Domain\Validation\ReceiptValidationInterface;
use App\Enums\ReceiptTypeEnum;
use App\Providers\Addons\Facades\JWTAuth;
use App\Rules\Receipt\ValidateStockRule;
use Illuminate\Validation\Rule;

class ReceiptDetailValidationStrategy implements ReceiptValidationInterface
{

    public function __construct(private readonly int $decimals)
    {

    }

    public function getRules(array $data = []): array
    {
        return [
            "items" => [
                "required",
                "array",
            ],
            "items.*.id" => [
                "nullable",
                "integer",
                Rule::exists('ComprobantesDetalle', 'IDDetalle'),
            ],
            "items.*.receiptId" => [
                "nullable",
                "integer",
                Rule::exists('Comprobantes', 'IDComprobante'),
            ],
            "items.*.quantity" => [
                "required",
                "numeric",
            ],
            "items.*.concept" => [
                "nullable",
                "string",
            ],
            "items.*.unitPrice" => [
                "required",
                'decimal:0,'.$this->decimals,
            ],
            "items.*.iva" => [
                "required",
                'decimal:0,2',
            ],
            "items.*.bonus" => [
                "nullable",
                'decimal:0,2',
            ],
            "items.*.conceptId" => [
                "nullable",
                "integer",
                Rule::exists('Conceptos', 'IDConcepto'),
                new ValidateStockRule($data),
            ],
            "items.*.subscriptionId" => [
                "nullable",
                "integer",
                Rule::exists('Abonos', 'IDAbono'),
            ],
            "items.*.accountPlanId" => [
                "nullable",
                "integer",
                Rule::requiredIf(JWTAuth::accountPlan()),
                Rule::exists('PlanDeCuentas', 'IDPlanDeCuenta'),
            ],
            "items.*.currencyId" => [
                "nullable",
                "integer",
                Rule::exists('Monedas', 'IDMoneda'),
            ],
            "items.*.categoryId" => [
                "nullable",
                "integer",
                Rule::exists('Categorias', 'IDCategoria'),
            ],
            "items.*.inventoryId" => [
                "nullable",
                "integer",
                Rule::exists('Inventarios', 'IDInventario'),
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
            'items.*.quantity.required' => 'Tenés que ingresar el :attribute.',
            'items.*.quantity.numeric' => 'El campo :attribute tiene que ser un número.',
            'items.*.concept.string' => 'El campo :attribute tiene que ser una cadena de texto.',
            'items.*.unitPrice.required' => 'Tenés que ingresar el :attribute.',
            'items.*.unitPrice.numeric' => 'El campo :attribute tiene que ser un número.',
            'items.*.unitPrice.decimal' => 'El campo :attribute tiene que tener hasta :decimal decimales.',
            'items.*.iva.required' => 'Tenés que ingresar el :attribute.',
            'items.*.iva.numeric' => 'El campo :attribute tiene que ser un número.',
            'items.*.bonus.numeric' => 'El campo :attribute tiene que ser un número.',
            'items.*.conceptId.integer' => 'El campo :attribute tiene que ser un número entero.',
            'items.*.conceptId.exists' => 'El campo :attribute no existe.',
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
            'items.*.quantity' => 'cantidad',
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