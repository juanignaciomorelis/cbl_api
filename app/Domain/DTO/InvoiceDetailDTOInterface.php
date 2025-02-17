<?php

namespace App\Domain\DTO;

interface InvoiceDetailDTOInterface
{
    public function getId(): ?int;

    public function getQuantity(): ?float;

    public function getDescription(): string;

    public function getUnitPrice(): ?float;

    public function getVat(): ?float;

    public function getDiscount(): ?float;

    public function getCurrencyId(): ?int;

    public function toArray(): array;

    public function getUnitPriceWithoutVat(): ?float;

    public function getUnitPriceWithVat(): ?float;

    public function getUnitPriceWithVatWithoutDiscount(): ?float;

    public function getTotalWithoutVat(): ?float;

    public function getTotalWithVat(): ?float;

    public function getApplyPerceptionRG5329(): ?bool;

    public function getCode(): ?string;

    public function getInventoryId(): ?int;

    public function getConceptId(): ?int;

    public function getAccountPlanCode(): string;

    public function getCostCenter(): string;
}