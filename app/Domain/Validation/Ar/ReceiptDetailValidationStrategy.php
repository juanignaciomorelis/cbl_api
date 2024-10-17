<?php

namespace App\Domain\Validation\Ar;

use App\Domain\Validation\ReceiptValidationInterface;
use App\Enums\ReceiptTypeEnum;
use Illuminate\Validation\Rule;

class ReceiptDetailValidationStrategy implements ReceiptValidationInterface
{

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
            "items.*.receipt_id" => [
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
            "items.*.unit_price" => [
                "required",
                'decimal:0,2',
            ],
            "items.*.vat" => [
                "required",
                'decimal:0,2',
            ],
            "items.*.discount" => [
                "nullable",
                'decimal:0,2',
            ],
            "items.*.concept_id" => [
                "nullable",
                "integer",
                Rule::exists('Conceptos', 'IDConcepto'),
            ],
            "items.*.subscription_id" => [
                "nullable",
                "integer",
                Rule::exists('Abonos', 'IDAbono'),
            ],
            "items.*.account_plan_id" => [
                "nullable",
                "integer",
                Rule::exists('PlanesCuentas', 'IDPlanCuenta'),
            ],
            "items.*.currency_id" => [
                "nullable",
                "integer",
                Rule::exists('Monedas', 'IDMoneda'),
            ],
            "items.*.category_id" => [
                "nullable",
                "integer",
                Rule::exists('Categorias', 'IDCategoria'),
            ],
            "items.*.inventory_id" => [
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
            'items.*.receipt_id.required' => 'Tenés que ingresar el :attribute.',
            'items.*.receipt_id.integer' => 'El campo :attribute tiene que ser un número entero.',
            'items.*.receipt_id.exists' => 'El campo :attribute no existe.',
            'items.*.quantity.required' => 'Tenés que ingresar el :attribute.',
            'items.*.quantity.numeric' => 'El campo :attribute tiene que ser un número.',
            'items.*.concept.string' => 'El campo :attribute tiene que ser una cadena de texto.',
            'items.*.unit_price.required' => 'Tenés que ingresar el :attribute.',
            'items.*.unit_price.numeric' => 'El campo :attribute tiene que ser un número.',
            'items.*.vat.required' => 'Tenés que ingresar el :attribute.',
            'items.*.vat.numeric' => 'El campo :attribute tiene que ser un número.',
            'items.*.discount.numeric' => 'El campo :attribute tiene que ser un número.',
            'items.*.concept_id.integer' => 'El campo :attribute tiene que ser un número entero.',
            'items.*.concept_id.exists' => 'El campo :attribute no existe.',
            'items.*.subscription_id.integer' => 'El campo :attribute tiene que ser un número entero.',
            'items.*.subscription_id.exists' => 'El campo :attribute no existe.',
            'items.*.account_plan_id.integer' => 'El campo :attribute tiene que ser un número entero.',
            'items.*.account_plan_id.exists' => 'El campo :attribute no existe.',
            'items.*.currency_id.integer' => 'El campo :attribute tiene que ser un número entero.',
            'items.*.currency_id.exists' => 'El campo :attribute no existe.',
            'items.*.category_id.integer' => 'El campo :attribute tiene que ser un número entero.',
            'items.*.category_id.exists' => 'El campo :attribute no existe.',
            'items.*.inventory_id.integer' => 'El campo :attribute tiene que ser un número entero.',
            'items.*.inventory_id.exists' => 'El campo :attribute no existe.',
        ];
    }

    public function getAttributes(): array
    {
        return [
            'items.*.id' => 'ID del detalle',
            'items.*.receipt_id' => 'ID del comprobante',
            'items.*.quantity' => 'cantidad',
            'items.*.concept' => 'concepto',
            'items.*.unit_price' => 'precio unitario',
            'items.*.vat' => 'IVA',
            'items.*.discount' => 'bonificación',
            'items.*.concept_id' => 'ID del concepto',
            'items.*.subscription_id' => 'ID del abono',
            'items.*.account_plan_id' => 'ID del plan de cuenta',
            'items.*.currency_id' => 'ID de la moneda',
            'items.*.category_id' => 'ID de la categoría',
            'items.*.inventory_id' => 'ID del inventario',
        ];
    }

    public function validateUserReceiptType(ReceiptTypeEnum $type): bool
    {
        return true;
    }
}