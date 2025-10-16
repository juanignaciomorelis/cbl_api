<?php

namespace App\Domain\DTO;

interface InvoiceTaxesDTOInterface
{
    public function toArray(): array;

    public function setTaxBase(?float $taxBase): void;

    public function setAmount(?float $amount): void;

    public function setDescription(?string $description): void;

    public function setType(?int $type): void;

    public function getId(): ?int;

    public function setId(?int $id): void;
    public function getAmount(): ?float;

    public function getIva(): ?float;
}
