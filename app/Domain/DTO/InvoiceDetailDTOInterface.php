<?php

namespace App\Domain\DTO;

interface InvoiceDetailDTOInterface
{
    // Métodos de identificación básica
    public function getId(): ?int;
    public function getConceptId(): ?int;
    public function getSubscriptionId(): ?int;
    public function getAccountPlanId(): ?int;
    public function getCategoryId(): ?int;
    public function getInventoryId(): ?int;
    public function getCurrencyId(): ?int;

    // Métodos de datos principales del detalle
    public function getQuantity(): ?float;
    public function getDescription(): string;
    public function getUnitPrice(): ?float;
    public function getVat(): ?float;
    public function getDiscount(): ?float;
    public function getInternalCost(): ?float;

    // Métodos de configuración de valores
    public function setInternalCost(?float $internalCost): void;
    public function setCurrencyId(int $currencyId): void;

    // Métodos para modelos relacionados
    public function getConceptModel();
    public function getAccountPlanModel();
    public function getCategoryModel();
    public function setConceptModel($conceptModel): void;
    public function setAccountPlanModel($accountPlanModel): void;
    public function setCategoryModel($categoryModel): void;

    // Métodos de información derivada
    public function getCode(): ?string;
    public function getAccountPlanCode(): string;
    public function getCostCenter(): string;
    public function getApplyPerceptionRG5329(): ?bool;

    // Método de serialización
    public function toArray(): array;
}
