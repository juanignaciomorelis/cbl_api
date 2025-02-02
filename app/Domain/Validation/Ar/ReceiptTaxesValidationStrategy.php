<?php

namespace App\Domain\Validation\Ar;

use App\Domain\Validation\ReceiptValidationInterface;
use App\Enums\ReceiptTypeEnum;

class ReceiptTaxesValidationStrategy implements ReceiptValidationInterface
{

    public function __construct(private readonly int $decimals)
    {
    }

    public function getRules(array $data = []): array
    {
        return [
            "taxes" => [
                "required",
                "array",
            ],
            "taxes.*.receiptId" => [
                "nullable",
                "integer",
            ],
            "taxes.*.vat" => [
                "required",
                'decimal:0,'.$this->decimals,
            ],
            "taxes.*.taxBase" => [
                "nullable",
                'decimal:0,'.$this->decimals,
            ],
            "taxes.*.description" => [
                "nullable",
                "string",
            ],
            "taxes.*.amount" => [
                "nullable",
                'decimal:0,'.$this->decimals,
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
            'taxes.*.receiptId.integer' => 'El :attribute debe ser un número entero',
            'taxes.*.vat.required' => 'El :attribute es requerido',
            'taxes.*.vat.numeric' => 'El :attribute debe ser un número',
            'taxes.*.taxBase.numeric' => 'La :attribute debe ser un número',
            'taxes.*.description.string' => 'La :attribute debe ser un texto',
            'taxes.*.amount.numeric' => 'El :attribute debe ser un número',
            'taxes.*.type.integer' => 'El :attribute debe ser un número entero',
        ];
    }

    public function getAttributes(): array
    {
        return [
            'taxes' => 'impuestos',
            'taxes.*.receiptId' => 'ID Comprobante',
            'taxes.*.vat' => 'IVA',
            'taxes.*.taxBase' => 'base Imponible',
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