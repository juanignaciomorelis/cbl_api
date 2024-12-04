<?php

namespace App\Domain\Validation\Ar;

use App\Domain\Validation\ReceiptValidationInterface;
use App\Enums\ReceiptTypeEnum;

class ReceiptTaxesValidationStrategy implements ReceiptValidationInterface
{

    public function getRules(array $data = []): array
    {
        return [
            "taxes" => [
                "required",
                "array",
            ],
            "taxes.*.receipt_id" => [
                "nullable",
                "integer",
            ],
            "taxes.*.vat" => [
                "required",
                'decimal:0,2',
            ],
            "taxes.*.tax_base" => [
                "nullable",
                'decimal:0,2',
            ],
            "taxes.*.description" => [
                "nullable",
                "string",
            ],
            "taxes.*.amount" => [
                "nullable",
                'decimal:0,2',
            ],
            "taxes.*.type" => [
                "nullable",
                "integer",
            ],
        ];
    }

    public function getMessages(): array
    {
        return [
            'taxes.*.receipt_id.integer' => 'El :attribute debe ser un número entero',
            'taxes.*.vat.required' => 'El :attribute es requerido',
            'taxes.*.vat.numeric' => 'El :attribute debe ser un número',
            'taxes.*.tax_base.numeric' => 'La :attribute debe ser un número',
            'taxes.*.description.string' => 'La :attribute debe ser un texto',
            'taxes.*.amount.numeric' => 'El :attribute debe ser un número',
            'taxes.*.type.integer' => 'El :attribute debe ser un número entero',
        ];
    }

    public function getAttributes(): array
    {
        return [
            'taxes' => 'impuestos',
            'taxes.*.receipt_id' => 'ID Comprobante',
            'taxes.*.vat' => 'IVA',
            'taxes.*.tax_base' => 'base Imponible',
            'taxes.*.description' => 'descripción',
            'taxes.*.amount' => 'importe',
            'taxes.*.type' => 'tipo',
        ];
    }

    public function validateUserReceiptType(ReceiptTypeEnum $type): bool
    {
        return true;
    }
}