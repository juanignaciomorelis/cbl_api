<?php

namespace App\Domain\DTO\Ar;

use App\Domain\DTO\CollectionDTOInterface;
use App\Enums\ReceiptTypeEnum;
use App\Models\Receipt;
use App\Repositories\Mssql\CollectionRepository;

class CollectionDTO implements CollectionDTOInterface
{
    private ?int $collectionId;
    private ?int $personId;
    private string $type;
    private ?string $date;
    private ?int $pointOfSaleId;
    private ?string $collectionNumber;
    private string $notes;
    private ?int $currencyId;
    private ?float $exchangeRate;
    private int $userId;
    private Receipt $receipt;
    private bool $isCreditNote;

    /**
     * Constructor for the CollectionDTO
     *
     * @param int $userId
     * @param int $collectionId
     * @param Receipt $receipt
     */
    public function __construct(
        int $userId,
        int $collectionId,
        Receipt $receipt,
    )
    {
        $this->isCreditNote = ReceiptTypeEnum::isCreditNote($receipt->Tipo);
        $this->userId = $userId;
        $this->receipt = $receipt;
        $this->collectionId = $collectionId;
        $this->personId = $receipt->IDPersona;
        $this->type = 'RC';
        $this->date = $receipt->FechaComprobante;
        $this->pointOfSaleId = $receipt->IDPuntoVenta;
        $this->notes = $this->isCreditNote ? 'Devolución de cobranza' : 'Cobranza generada automáticamente por ' . $receipt->saleCondition->Nombre;
        $this->currencyId = $receipt->IDMoneda;
        $this->exchangeRate = $receipt->TipoDeCambio;
        $this->collectionNumber = resolve(CollectionRepository::class)->getNextCollectionNumber($this->type, $this->userId);
    }

    /**
     * Returns the collection detail for the collection.
     *
     * @return CollectionDetailDTO
     */
    public function getCollectionDetail(): CollectionDetailDTO
    {
        return new CollectionDetailDTO(
            $this->receipt->Tipo,
            str_pad($this->receipt->salePoint->Punto, 4, '0', STR_PAD_LEFT),
            $this->receipt->Numero,
            $this->receipt->Total,
            $this->receipt->IDComprobante
        );
    }

    /**
     * Returns the payment method for the collection.
     *
     * @return CollectionsPaymentMethodDTO
     */
    public function getCollectionPaymentMethod(): CollectionsPaymentMethodDTO
    {
        return new CollectionsPaymentMethodDTO($this->receipt, $this->isCreditNote);
    }

    /**
     * Converts the DTO into an associative array with keys in Spanish.
     *
     * @return array
     */
    public function toArray(): array
    {
        return [
            'IDCobranza' => $this->collectionId,
            'IDPersona' => $this->personId,
            'IDUsuario' => $this->userId,
            'Tipo' => $this->type,
            'Fecha' => $this->date,
            'IDPuntoVenta' => $this->pointOfSaleId,
            'NumeroCobranza' => $this->collectionNumber,
            'Observaciones' => $this->notes,
            'IDMoneda' => $this->currencyId,
            'TipoDeCambio' => $this->exchangeRate,
        ];
    }
}