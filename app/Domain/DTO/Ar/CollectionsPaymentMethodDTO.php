<?php

namespace App\Domain\DTO\Ar;

class CollectionsPaymentMethodDTO
{
    private ?int $collectionId;
    private float $amount;
    private ?string $paymentMethod;
    private ?int $bankId;
    private ?int $cashRegisterId;
    private string $referenceNumber;

    public function __construct(array $data, private readonly bool $update = false)
    {
        $this->amount = $data['amount'] ?? null;
        $this->paymentMethod = $data['paymentMethod'] ?? '';
        $this->bankId = $data['bankId'] ?? null;
        $this->cashRegisterId = $data['cashRegisterId'] ?? null;
        $this->referenceNumber = $data['referenceNumber'] ?? null;
    }

    public function setCollectionId(int $collectionId): void
    {
        $this->collectionId = $collectionId;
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
        ];

        /*switch ($this->paymentMethod) {
            case 'cheque':
                $this->setChequeData($payload);
                break;
            case 'efectivo':
                $this->setCashData($payload);
                break;
            case 'tarjeta':
                $this->setCardData($payload);
                break;
            case 'transferencia':
                $this->setTransferData($payload);
                break;
            case 'deposito':
                $this->setDepositData($payload);
                break;
        }*/

        return $payload;
    }

}