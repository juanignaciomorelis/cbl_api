<?php

namespace App\Domain\DTO;

use App\Enums\ChannelEnum;
use App\Enums\ModeTypeEnum;
use App\Models\CondicionesVenta;
use App\Models\Receipt;
use App\Models\SaleCondition;
use DateTime;
use Illuminate\Database\Eloquent\Collection;

interface InvoiceDTOInterface
{
    public function setItems(Collection $items): void;

    public function setTaxes(Collection $taxes): void;

    public function setPersonId(int $personId): void;

    public function setObservations(string $observations): void;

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

    public function getTotalBonuses(): float;

    public function getVatTotals(): array;

    public function getTotalTaxes(): float;

    public function getTotalPerceptions(): float;

    public function getNonTaxableAmount(): float;

    public function getItems(): array;

    public function getTaxes(): array;

    public function hasSaleOrderChanged(): bool;

    public function getSalesCondition(): ?SaleCondition;

    public function getChannelEnum(): ChannelEnum;

    public function hasSaleOrderOrItemsChanged(?Receipt $receipt): bool;

    public function hasReceiptOrItemsChanged(Receipt $receipt): bool;

    public function getInventoryId(): ?int;

    public function sellWithoutStock(): bool;

    public function getReceipt(): ?Receipt;

    public function getSaleOrderId(): ?int;

    public function getMode(): ModeTypeEnum;

    public function getIssue(): bool;

    public function getSalePointId(): ?int;

    public function getReceiptType(): ?string;

    public function isMiPyME(): bool;

    public function getReceiptDate(): ?DateTime;

    public function buildPayload(): self;

    public function buildPayloadCreditNote(): self;

    public function setIssue(bool $issue): void;
}
