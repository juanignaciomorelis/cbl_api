<?php

namespace App\Domain\DTO\Ar\Collection;

use App\Exceptions\ValidationErrorProcessingException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CollectionsPaymentMethodDTO
{
    private const PAYMENT_TYPE_MAP = [
        'debito' => 'Débito',
        'deposito' => 'Depósito'
    ];

    private const CASH_PAYMENT = 'efectivo';
    private const CREDIT_NOTE_PAYMENT = 'nota de credito';


    private ?int $collectionId;
    private float $amount;
    private ?string $paymentMethod;
    private ?int $bankId;
    private ?int $cashRegisterId;
    private string $referenceNumber;
    private ?int $checkId;
    private ?int $creditNoteId;
    private ?int $associatedReceiptId;

    /**
     * @throws ValidationErrorProcessingException
     */
    public function __construct(array $data, private readonly bool $update = false)
    {
        $this->amount = $data['amount'] ?? null;
        $this->paymentMethod = $data['paymentMethod'] ?? '';
        $this->bankId = $data['bankId'] ?? null;
        $this->cashRegisterId = $data['cashRegisterId'] ?? null;
        $this->referenceNumber = $data['referenceNumber'] ?? null;
        $this->checkId = $data['checkId'] ?? null;
        $this->creditNoteId = $data['creditNoteId'] ?? null;
        $this->associatedReceiptId = $data['associatedReceiptId'] ?? null;

        $this->validate();
    }

    public function setCollectionId(int $collectionId): void
    {
        $this->collectionId = $collectionId;
    }

    public function getAmount()
    {
        return $this->amount;
    }

    public function toArray(): array
    {
        $payload = [
            'IDCobranza' => $this->collectionId,
            'Importe' => $this->amount,
            'FormaDePago' => $this->paymentMethod,
            'IDBanco' => $this->bankId,
            'IDCaja' => $this->cashRegisterId,
            'NroReferencia' => $this->referenceNumber,
            'IDCheque' => $this->checkId,
            'IDNotaCredito' => $this->creditNoteId,
            'IDComprobanteAsociado' => $this->associatedReceiptId,
        ];

        return $this->normalizePaymentPayload($payload);
    }

    private function normalizePaymentPayload(array $payload): array
    {
        $data = $payload;

        $paymentMethod = strtolower($data['FormaDePago']);

        $data['FormaDePago'] = match ($paymentMethod) {
            'debito' => 'Débito',
            'deposito' => 'Depósito',
            default => $paymentMethod,
        };

        if ($paymentMethod != 'efectivo') {
            $data['IDCaja'] = null;
        } else {
            $data['IDBanco'] = null;
        }

        if ($paymentMethod != 'nota de credito') {
            $data['IDNotaCredito'] = null;
            $data['IDComprobanteAsociado'] = null;
        }

        return $data;
    }

    private function validate(): void
    {
        $validator = Validator::make(
            [
                'checkId' => $this->checkId,
            ],
            [
                'checkId' => [
                    Rule::requiredIf(strtolower($this->paymentMethod) == 'cheque'),
                ],
            ],
            [
                'checkId.required' => "El cheque " . $this->referenceNumber . " no se encuentra correctamente agregado. Eliminelo y vuelvo a ingresarlo",
            ]
        );

        if ($validator->fails()) {
            throw new ValidationErrorProcessingException($validator->errors()->first());
        }
    }
}
