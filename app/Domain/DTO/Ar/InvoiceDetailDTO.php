<?php

namespace App\Domain\DTO\Ar;

use App\Domain\DTO\InvoiceDetailDTOInterface;
use App\Repositories\Mssql\ConceptsRepository;

class InvoiceDetailDTO implements InvoiceDetailDTOInterface
{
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

        $this->cachedConcept = $this->getConcept();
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

    public function getDiscount(): float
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
        return $this->calculateSubTotal(false);
    }

    public function getUnitPriceWithVat(): float
    {
        return $this->calculateSubTotal();
    }

    public function getUnitPriceWithVatWithoutDiscount(): float
    {
        return $this->calculateSubTotal(true, false);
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

    private function calculateSubTotal(bool $includeVat = true, bool $includeDiscount = true): float
    {
        $subTotal = $this->unitPrice;

        if ($includeDiscount && $this->discount > 0) {
            $subTotal -= ($subTotal * $this->discount) / 100;
        }

        if ($includeVat && $this->vat > 0) {
            $subTotal += ($subTotal * $this->vat) / 100;
        }

        return $subTotal;
    }

    private function getConcept(): ?\App\Models\Concept
    {
        if (is_a($this->cachedConcept, \App\Models\Concept::class)) {
            return $this->cachedConcept;
        }

        if (!$this->conceptId) {
            return null;
        }

        $concept = new ConceptsRepository();
        return $concept->getConceptById($this->conceptId);
    }
}