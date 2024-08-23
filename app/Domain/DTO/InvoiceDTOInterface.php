<?php

namespace App\Domain\DTO;

use App\Models\Currency;

interface InvoiceDTOInterface
{
    public function setId(?int $id): void;

    public function setItems(array $items): void;

    public function setTaxes(array $taxes): void;

    public function setSubtotal(float $subtotal): void;

    public function setTotal(float $total): void;

    public function toArray(): array;

    public function getCurrency(): ?Currency;

    public function getSubtotal(): float;

    public function getSubTotalWithVAT(): float;

    public function getVAT(): float;

    public function getTotal(): float;

    public function getPerceptionIvaRG5329_15(): float;

    public function getPerceptionIvaRG5329_3(): float;

    public function getPerceptionIIBB(): float;

    public function getVATPerception(): float;

    public function getItems(): array;
}
