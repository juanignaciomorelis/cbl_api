<?php

namespace App\Domain\DTO\Ar\Invoice;

use App\Domain\DTO\InvoiceTaxesDTOInterface;

class InvoiceTaxesDTO implements InvoiceTaxesDTOInterface
{
    private ?int $id;
    private ?float $iva;
    private ?float $taxBase;
    private ?string $description;
    private ?float $amount;
    private ?int $type;
    private ?float $subtotal;

    public function __construct(array $payload)
    {
        $this->id = $this->getPayloadValue($payload, 'id', 'IDTributo');
        $this->iva = $this->getPayloadValue($payload, 'iva', 'Iva') > 0 ? $this->getPayloadValue($payload, 'iva', 'Iva') : null;
        $this->taxBase = floatval($this->getPayloadValue($payload, 'taxBase', 'BaseImp'));
        $this->amount = $this->getPayloadValue($payload, 'amount', 'Importe');
        $this->description = $this->iva ? "Impuestos Internos" : $this->getPayloadValue($payload, 'description', 'Descripcion');
        $this->type = $this->iva ? 4 : $this->getPayloadValue($payload, 'type', 'Tipo');
    }

    /**
     * @param float|null $subtotal
     * @return void
     */
    public function setSubtotal(?float $subtotal): void
    {
        $this->subtotal = $subtotal;
    }

    /**
     * @return int|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @param int|null $id
     * @return void
     */
    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    /**
     * Convert the object to an array.
     *
     * @return array
     */
    public function toArray(): array
    {
        return [
            'Iva' => $this->iva,
            'BaseImp' => $this->getTaxBase(),
            'Importe' => $this->getAmount(),
            'Descripcion' => $this->description,
            'Tipo' => $this->type,
        ];
    }

    public function getAmount(): ?float
    {
        return $this->amount ?? ($this->iva ? round($this->subtotal * $this->iva / 100, 2) : null);
    }

    private function getTaxBase(): ?float
    {
        return $this->taxBase ?? ($this->iva ? round($this->subtotal, 2) : null);
    }

    private function getPayloadValue(array $payload, string $key, string $alternativeKey = null) {
        return isset($payload[$key]) ? $payload[$key] : ($alternativeKey !== null && isset($payload[$alternativeKey]) ? $payload[$alternativeKey] : null);
    }
}
