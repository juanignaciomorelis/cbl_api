<?php

namespace App\Domain\DTO\Ar;

use App\Models\Receipt;

class CollectionDetailDTO
{
    public string $receipt = '';
    public float $amount = 0.0;
    public ?int $receiptId = null;

    public function __construct(
        string $type,
        string $salePoint,
        string $number,
        float $amount,
        int $receiptId
    )
    {
        $this->receipt = $type . ' ' . $salePoint .'-' . $number;
        $this->amount = $amount;
        $this->receiptId = $receiptId;
    }

    public function toArray(): array
    {
        return [
            'Comprobante' => $this->receipt,
            'Importe' => $this->amount,
            'IDComprobante' => $this->receiptId,
        ];
    }
}