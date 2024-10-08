<?php

namespace App\Domain\DTO;

interface InvoiceTaxesDTOInterface
{
    public function toArray(): array;

    public function setSubtotal(?float $subtotal): void;

    public function getId(): ?int;

    public function setId(?int $id): void;

    public function getAmount(): ?float;
}