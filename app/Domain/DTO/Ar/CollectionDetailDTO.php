<?php

namespace App\Domain\DTO\Ar;

class CollectionDetailDTO
{
    private int $collectionId;
    private ?int $receiptId;
    private ?float $amount;
    private ?float $collectionExchangeRate;
    private ?int $collectionCurrencyId;

    public function __construct(
        array $payload,
        private readonly int $currencyId,
        private readonly float $exchangeRate,
        private readonly bool $update = false
    )
    {
        $this->receiptId = $payload["receiptId"] ?? null;
        $this->amount = $payload["amount"] ?? null;
        $this->collectionExchangeRate = $payload["exchangeRate"] ?? null;
        $this->collectionCurrencyId = $payload["currencyId"] ?? null;
    }

    public function getAmount()
    {
        return $this->amount;
    }

    public function setCollectionId(int $collectionId): void
    {
        $this->collectionId = $collectionId;
    }

    public function toArray(): array
    {
        return [
            "IDComprobante" => $this->receiptId,
            "IDCobranza" => $this->collectionId,
            "Importe" => $this->amount,
            "IDMonedaCobranza" => $this->currencyId,
            "TipoDeCambioCobranza" => $this->exchangeRate,
            "DifTipoDeCambio" => $this->collectionExchangeRate,
            "IDMoneda" => $this->collectionCurrencyId,
        ];
    }
}