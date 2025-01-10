<?php

namespace App\Domain\DTO\Ar;

use App\Models\Receipt;

class CollectionsPaymentMethodDTO
{
    private float $amount;
    private string $paymentMethod;
    private ?int $bankId;
    private ?int $cashRegisterId;
    private string $referenceNumber;

    public function __construct(
        Receipt $receipt,
        bool    $isCreditNote,
    )
    {
        $referenceNumber = '';
        $associatedReceipt = $receipt->associatedReceipt ?? null;
        if ($associatedReceipt && $isCreditNote) {
            $type = $associatedReceipt->Tipo;
            $point = str_pad($associatedReceipt->salePoint->Punto, 4, '0', STR_PAD_LEFT);
            $number = $associatedReceipt->Numero;
            $referenceNumber = 'Asociada a ' . $type . ' ' . $point . '-' . $number;
        }
        $this->amount = $receipt->ImporteTotalNeto;
        $this->paymentMethod = $receipt->saleCondition->FormaDePago;
        $this->bankId = $receipt->saleCondition->IDBanco;
        $this->cashRegisterId = $receipt->saleCondition->IDCaja;
        $this->referenceNumber = $referenceNumber;
    }

    public function toArray(): array
    {
        return [
            'Importe' => $this->amount,
            'FormaDePago' => $this->paymentMethod,
            'IDBanco' => $this->bankId,
            'IDCaja' => $this->cashRegisterId,
            'NroReferencia' => $this->referenceNumber,
        ];
    }
}