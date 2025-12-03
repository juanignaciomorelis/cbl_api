<?php

namespace App\Domain\Validation\Ar;

use App\Domain\DTO\InvoiceDTOInterface;
use App\Domain\Validation\ReceiptValidationInterface;
use App\Enums\ReceiptTypeEnum;
use Illuminate\Foundation\Http\FormRequest;

class ReceiptTaxesValidationStrategy implements ReceiptValidationInterface
{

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
            "taxes.*.iva" => [
                "required",
                'decimal:0,2',
            ],
            "taxes.*.taxBase" => [
                "nullable",
                'decimal:0,2',
            ],
            "taxes.*.description" => [
                "nullable",
                "string",
            ],
            "taxes.*.amount" => [
                "nullable",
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
            'taxes.*.iva.required' => 'El :attribute es requerido',
            'taxes.*.iva.numeric' => 'El :attribute debe ser un número',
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
            'taxes.*.iva' => 'IVA',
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

    public function prepareForValidation(FormRequest $request): void
    {
        // TODO: Implement prepareForValidation() method.
    }

    public function authorize(FormRequest $request): bool
    {
        return true;
    }

    public function passedValidation(FormRequest $request): void
    {
        // TODO: Implement passedValidation() method.
    }

    public function setDto(InvoiceDTOInterface $dto): void
    {
        // TODO: Implement setDto() method.
    }
}
