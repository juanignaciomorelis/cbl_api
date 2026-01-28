<?php

namespace App\Domain\DTO\Ar\Invoice;

use App\Domain\DTO\InvoiceDetailDTOInterface;

class InvoiceDetailDTO implements InvoiceDetailDTOInterface
{
    private ?int $id;
    private ?float $quantity;
    private ?string $concept;
    private ?float $unitPrice;
    private ?float $vat;
    private ?float $discount;
    private ?float $internalCost;
    private ?int $conceptId;
    private ?int $subscriptionId;
    private ?int $accountPlanId;
    private ?int $currencyId;
    private ?int $categoryId;
    private ?int $inventoryId;
    private $conceptModel;
    private $accountPlanModel;
    private $categoryModel;

    public function __construct(array $item, ?float $defaultDiscount = 0)
    {
        $this->id = $item['id'] ?? $item['IDDetalle'] ?? null;
        $this->quantity = $this->castFloatOrNull($item['total'] ?? $item['Cantidad'] ?? null);
        $this->concept = $item['concept'] ?? $item['Concepto'] ?? null;
        $this->unitPrice = $this->castFloatOrNull($item['unitPrice'] ?? $item['PrecioUnitario'] ?? null);
        $this->vat = $this->castFloatOrNull($item['iva'] ?? $item['Iva'] ?? null);
        $this->discount = $this->castFloatOrNull($item['bonus'] ?? $item['Bonificacion'] ?? $defaultDiscount);
        $this->internalCost = $item['internalCost'] ?? null;
        $this->conceptId = $this->getItemValue($item, 'conceptId', 'IDConcepto');
        $this->subscriptionId = $this->getItemValue($item, 'subscriptionId', 'IDAbono');
        $this->accountPlanId = $this->getItemValue($item, 'accountPlanId', 'IDPlanDeCuenta');
        $this->currencyId = $this->getItemValue($item, 'currencyId', 'IDMoneda');
        $this->categoryId = $this->getItemValue($item, 'categoryId', 'IDCategoria');
        $this->inventoryId = $this->getItemValue($item, 'inventoryId', 'IDInventario');

        // Solo asignamos los modelos si vienen en $item, pero no los cargamos aquí
        $this->conceptModel = $item['conceptModel'] ?? null;
        $this->accountPlanModel = $item['accountPlanModel'] ?? null;
        $this->categoryModel = $item['categoryModel'] ?? null;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUnitPrice(): float
    {
        return $this->unitPrice ?? 0;
    }

    public function getQuantity(): ?float
    {
        return $this->quantity;
    }

    public function getVat(): ?float
    {
        return $this->vat;
    }

    public function getDiscount(): ?float
    {
        return $this->discount;
    }

    public function getCurrencyId(): ?int
    {
        return $this->currencyId;
    }

    public function getInventoryId(): ?int
    {
        return $this->inventoryId;
    }

    public function getConceptId(): ?int
    {
        return $this->conceptId;
    }

    public function getSubscriptionId(): ?int
    {
        return $this->subscriptionId;
    }

    public function getAccountPlanId(): ?int
    {
        return $this->accountPlanId;
    }

    public function getCategoryId(): ?int
    {
        return $this->categoryId;
    }

    public function getInternalCost(): ?float
    {
        return $this->internalCost;
    }

    public function setInternalCost(?float $internalCost): void
    {
        $this->internalCost = $internalCost;
    }

    public function setConceptModel($conceptModel): void
    {
        $this->conceptModel = $conceptModel;
    }

    public function setAccountPlanModel($accountPlanModel): void
    {
        $this->accountPlanModel = $accountPlanModel;
    }

    public function setCategoryModel($categoryModel): void
    {
        $this->categoryModel = $categoryModel;
    }

    public function setCurrencyId(int $currencyId): void
    {
        $this->currencyId = $currencyId;
    }

    // Accesores para los modelos
    public function getConceptModel()
    {
        return $this->conceptModel;
    }

    public function getAccountPlanModel()
    {
        return $this->accountPlanModel;
    }

    public function getCategoryModel()
    {
        return $this->categoryModel;
    }

    public function getApplyPerceptionRG5329(): bool
    {
        return $this->conceptModel?->AplicaRG5329 ?? false;
    }

    public function getCode(): string
    {
        return $this->conceptModel?->Codigo ?? '';
    }

    public function getDescription(): string
    {
        return $this->concept ?? '';
    }

    public function getAccountPlanCode(): string
    {
        return $this->accountPlanModel?->Codigo ?? '';
    }

    public function getCostCenter(): string
    {
        return trim(($this->categoryModel?->Nombre ?: '') . ($this->categoryModel?->parent ? ' - ' . $this->categoryModel?->parent?->Nombre : ''));
    }

    public function toArray(): array
    {
        $payload = [
            'IDConcepto' => $this->conceptId,
            'IDAbono' => $this->subscriptionId,
            'IDPlanDeCuenta' => $this->accountPlanId,
            'IDMoneda' => $this->currencyId,
            'IDCategoria' => $this->categoryId,
            'IDInventario' => $this->inventoryId,
        ];

        return array_merge([
            'Cantidad' => $this->quantity,
            'Concepto' => $this->concept,
            'PrecioUnitario' => $this->getUnitPrice(),
            'Iva' => $this->vat,
            'Bonificacion' => $this->discount,
        ], array_filter($payload, function ($value) {
            return !is_null($value);
        }));
    }

    private function getItemValue($item, string $key, string $alternativeKey): ?int
    {
        return !empty($item[$key]) ? (int)$item[$key] : (!empty($item[$alternativeKey]) ? (int)$item[$alternativeKey] : null);
    }

    private function castFloatOrNull($value): ?float
    {
        if (!isset($value)) {
            return null;
        }

        // Normalizar el valor antes de convertir a float
        $valueStr = trim((string)$value);

        // Reemplazar coma por punto
        $valueStr = str_replace(',', '.', $valueStr);

        // Si empieza con punto, anteponer 0
        if (str_starts_with($valueStr, '.')) {
            $valueStr = '0' . $valueStr;
        }

        return (float)$valueStr;
    }
}
