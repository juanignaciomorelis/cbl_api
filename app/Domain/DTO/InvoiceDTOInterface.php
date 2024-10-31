<?php

namespace App\Domain\DTO;

use App\Enums\ChannelEnum;
use App\Models\CondicionesVenta;
use App\Models\Receipt;

interface InvoiceDTOInterface
{
    public function setItems(array $items): void;

    public function setTaxes(array $taxes): void;

    public function setPersonId(int $personId): void;

    public function toArray(): array;

    public function getVAT(): float;

    public function getPerceptionIvaRG5329_15(): float;

    public function getPerceptionIvaRG5329_3(): float;

    public function getPerceptionIIBB(): float;

    public function getVATPerception(): float;

    public function getInternalTaxes(): float;

    public function getSubtotal(): float;

    public function getSubTotalWithVAT(): float;

    public function getTotal(): float;

    public function getTotalTaxes(): float;

    public function getItems(): array;

    public function getTaxes(): array;

    public function hasSaleOrderChanged(): bool;

    public function getSalesCondition(): ?CondicionesVenta;

    public function getChannelEnum(): ChannelEnum;

    public function hasSaleOrderOrItemsChanged(?Receipt $receipt): bool;

    public function hasReceiptOrItemsChanged(Receipt $receipt): bool;
}
