<?php

namespace App\Domain\DTO\Ar\Invoice;

use App\Domain\DTO\InvoiceTaxesDTOInterface;

class InvoiceTaxesDTO implements InvoiceTaxesDTOInterface
{
    private ?int $id;
    private ?float $iva;
    private ?float $taxBase;
    private ?string $description;
    private ?int $type;

    public function __construct(array $payload)
    {
        $this->id = $this->getPayloadValue($payload, 'id', 'IDTributo');
        $this->iva = $this->getPayloadValue($payload, 'iva', 'Iva');
        $this->taxBase = $this->getPayloadValue($payload, 'taxBase', 'BaseImp');
        $this->description = $this->getPayloadValue($payload, 'description', 'Descripcion');
        $this->type = $this->getPayloadValue($payload, 'type', 'Tipo');
    }

    public function setType(?int $type): void
    {
        $this->type = $type;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function setTaxBase(?float $taxBase): void
    {
        $this->taxBase = $taxBase;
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

    public function getIva(): ?float
    {
        return $this->iva;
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
            'BaseImp' => round($this->taxBase, 2),
            'Importe' => round($this->taxBase * $this->iva / 100, 2),
            'Descripcion' => $this->description,
            'Tipo' => $this->type,
        ];
    }

    public function getAmount(): ?float
    {
        return $this->amount ?? null;
    }

    private function getTaxBase(): ?float
    {
        return $this->taxBase ?? null;
    }

    private function getPayloadValue(array $payload, string $key, string $alternativeKey = null) {
        return $payload[$key] ?? ($alternativeKey !== null && isset($payload[$alternativeKey]) ? $payload[$alternativeKey] : null);
    }
}
