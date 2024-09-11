<?php

namespace App\Domain\DTO\Ar;

use App\Domain\DTO\InvoiceDetailDTOInterface;
use App\Repositories\Mssql\ConceptsRepository;

class InvoiceDetailDTO implements InvoiceDetailDTOInterface
{

    private ?int $id;
    private ?int $receiptId;
    private ?float $quantity;
    private ?string $concept;
    private ?float $unitPrice;
    private ?float $vat;
    private ?float $discount;
    private ?int $conceptId;
    private ?int $subscriptionId;
    private ?int $accountPlanId;
    private ?int $currencyId;
    private ?int $categoryId;
    private ?int $inventoryId;
    private ?\App\Models\Concept $cachedConcept;

    public function __construct(array $item)
    {
        $this->id = $item['id'] ?? null;
        $this->receiptId = $item['receipt_id'] ?? null;
        $this->quantity = $item['quantity'] ?? null;
        $this->concept = $item['concept'] ?? null;
        $this->unitPrice = $item['unit_price'] ?? null;
        $this->vat = $item['vat'] ?? null;
        $this->discount = $item['discount'] ?? null;
        $this->conceptId = $item['concept_id'] ?? null;
        $this->subscriptionId = $item['subscription_id'] ?? null;
        $this->accountPlanId = $item['account_plan_id'] ?? null;
        $this->currencyId = $item['currency_id'] ?? null;
        $this->categoryId = $item['category_id'] ?? null;
        $this->inventoryId = $item['inventory_id'] ?? null;

        $this->cachedConcept = null;
        $this->cachedConcept = $this->getConcept();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUnitPrice(): float
    {
        return $this->unitPrice;
    }

    public function getQuantity(): float
    {
        return $this->quantity;
    }

    public function getVat(): float
    {
        return $this->vat;
    }

    public function getDiscount(): ?float
    {
        return $this->discount;
    }

    public function getCurrencyId(): int
    {
        return $this->currencyId;
    }

    public function toArray(): array
    {
        $payload = [
            'IDComprobante' => $this->receiptId,
            'Cantidad' => $this->quantity,
            'Concepto' => $this->concept,
            'PrecioUnitario' => $this->unitPrice,
            'Iva' => $this->vat,
            'Bonificacion' => $this->discount,
            'IDConcepto' => $this->conceptId,
            'IDAbono' => $this->subscriptionId,
            'IDPlanDeCuenta' => $this->accountPlanId,
            'IDMoneda' => $this->currencyId,
            'IDCategoria' => $this->categoryId,
            'IDInventario' => $this->inventoryId,
        ];

        return array_filter($payload, function ($value) {
            return !is_null($value);
        });
    }

    public function getUnitPriceWithoutVat(): float
    {
        return $this->applyDiscount($this->unitPrice);
    }

    public function getUnitPriceWithVat(): float
    {
        return $this->applyVat($this->getUnitPriceWithoutVat());
    }

    public function getUnitPriceWithVatWithoutDiscount(): float
    {
        return $this->applyDiscount($this->getUnitPriceWithVat());
    }

    public function getTotalWithoutVat(): float
    {
        return $this->quantity * $this->getUnitPriceWithoutVat();
    }

    public function getTotalWithVat(): float
    {
        return $this->quantity * $this->getUnitPriceWithVat();
    }

    public function getApplyPerceptionRG5329(): bool
    {
        return $this->cachedConcept ? $this->cachedConcept->AplicaRG5329 : false;
    }

    public function getCode(): string
    {
        return $this->cachedConcept ? $this->cachedConcept->Codigo : '';
    }

    private function getConcept(): ?\App\Models\Concept
    {
        if (!$this->conceptId) {
            return null;
        }

        if ($this->cachedConcept instanceof \App\Models\Concept) {
            return $this->cachedConcept;
        }

        $conceptRepository = new ConceptsRepository();
        $this->cachedConcept = $conceptRepository->getConceptById($this->conceptId);

        return $this->cachedConcept;
    }

    private function applyDiscount($amount): float
    {
        if ($this->discount > 0) {
            $amount = $amount - ($amount * $this->discount / 100);
        }
        return $amount;
    }

    private function applyVat($amount): float
    {
        if ($this->vat > 0) {
            $amount = $amount + ($amount * $this->vat / 100);
        }
        return $amount;
    }
}