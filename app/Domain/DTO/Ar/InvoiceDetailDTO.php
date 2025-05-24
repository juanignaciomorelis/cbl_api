<?php

namespace App\Domain\DTO\Ar;

use App\Domain\DTO\InvoiceDetailDTOInterface;
use App\Models\Persona;
use App\Models\Usuario;
use App\Repositories\Mssql\CategoriesRepository;
use App\Repositories\Mssql\ConceptsRepository;
use App\Repositories\Mssql\PlanDeCuentaRepository;

class InvoiceDetailDTO implements InvoiceDetailDTOInterface
{
    private ?int $id;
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
    private $conceptModel;

    private $accountPlanModel;

    private $categoryModel;

    public function __construct(
        private readonly Usuario $user,
        private readonly ?Persona $person,
        private readonly string $country,
        private readonly bool $applyVat = false,
        $item
    )
    {
        $unitPrice = $this->calculateAdjustedUnitPrice(
            $item['unitPrice']  ?? null,
            $item['iva'] ?? null
        );

        $this->id = $item['id'] ?? $item['IDDetalle'] ?? null;
        $this->quantity = $item['total'] ?? $item['Cantidad'] ?? null;
        $this->concept = $item['concept'] ?? $item['Concepto'] ?? null;
        $this->unitPrice = $unitPrice ?? $item['PrecioUnitario'] ?? null;
        $this->vat = $item['iva'] ?? $item['Iva'] ?? null;
        $this->discount = $item['bonus'] ?? $item['Bonificacion'] ?? $this->person?->PorcentajeDescFijo ?? 0;
        $this->conceptId = $this->getItemValue($item, 'conceptId', 'IDConcepto');
        $this->subscriptionId = $this->getItemValue($item, 'subscriptionId', 'IDAbono');
        $this->accountPlanId = $this->getItemValue($item, 'accountPlanId', 'IDPlanDeCuenta');
        $this->currencyId = $this->getItemValue($item, 'currencyId', 'IDMoneda');
        $this->categoryId = $this->getItemValue($item, 'categoryId', 'IDCategoria');
        $this->inventoryId = $this->getItemValue($item, 'inventoryId', 'IDInventario');

        $this->conceptModel = $item->conceptModel ?? $this->getConcept();
        $this->accountPlanModel = $item->accountPlan ?? $this->getAccountPlan();
        $this->categoryModel = $item->categoryModel ?? $this->getCategory();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUnitPrice(): float
    {
        return $this->unitPrice;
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

    public function getCurrencyId(): int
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

    public function toArray(): array
    {
        $payload = [
            'IDConcepto' => $this->conceptId,
            'IDAbono' => $this->subscriptionId,
            'IDPlanDeCuenta' => $this->accountPlanId,
            'IDMoneda' => $this->currencyId ?? $this->fetchCurrencyIdFromConcept(),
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

    public function getUnitPriceWithoutVat(): float
    {
        return $this->applyDiscount($this->getUnitPrice());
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
        return $this->conceptModel?->AplicaRG5329 ?? false;
    }

    public function getCode(): string
    {
        return $this->conceptModel?->Codigo ?? '';
    }

    public function getDescription(): string
    {
        return $this->concept;
    }

    public function getAccountPlanCode(): string
    {
        return $this->accountPlanModel?->Codigo ?? '';
    }

    public function getCostCenter(): string
    {
        return trim(($this->categoryModel?->Nombre ?: '') . ($this->categoryModel?->parent ? ' - ' . $this->categoryModel?->parent?->Nombre : ''));
    }

    private function getConcept(): ?\App\Models\Concept
    {
        if (!$this->conceptId) {
            return null;
        }

        if (!empty($this->conceptModel) && $this->conceptModel instanceof \App\Models\Concept) {
            return $this->conceptModel;
        }

        $conceptRepository = resolve(ConceptsRepository::class);
        $this->conceptModel = $conceptRepository->getConceptById($this->conceptId);

        return $this->conceptModel;
    }

    private function getAccountPlan(): ?\App\Models\PlanDeCuenta
    {
        if (!$this->accountPlanId) {
            return null;
        }

        if (!empty($this->accountPlanModel) && $this->accountPlanModel instanceof \App\Models\PlanDeCuenta) {
            return $this->accountPlanModel;
        }

        $accountPlanRepository = new PlanDeCuentaRepository($this->user->IDUsuario, $this->country);
        $this->accountPlanModel = $accountPlanRepository->getAccountPlanById($this->accountPlanId);

        return $this->accountPlanModel;
    }

    private function getCategory()
    {
        if (!$this->categoryId) {
            return null;
        }

        if (!empty($this->categoryModel) && $this->categoryModel instanceof \App\Models\Category) {
            return $this->categoryModel;
        }

        $categoryRepository = resolve(CategoriesRepository::class);
        $this->categoryModel = $categoryRepository->getCategoryById($this->categoryId);

        return $this->categoryModel;
    }

    private function applyDiscount($amount): float
    {
        if ($this->discount > 0) {
            $amount = $amount - ($amount * $this->discount / 100);
        }
        return $amount ?? 0;
    }

    private function applyVat($amount): float
    {
        if ($this->vat > 0) {
            $amount = $amount + ($amount * $this->vat / 100);
        }
        return $amount ?? 0;
    }

    private function getItemValue($item, string $key, string $alternativeKey): ?int
    {
        return !empty($item[$key]) ? (int)$item[$key] : (!empty($item[$alternativeKey]) ? (int)$item[$alternativeKey] : null);
    }

    private function fetchCurrencyIdFromConcept(): ?int
    {
        if (empty($this->conceptId)) {
            return null;
        }

        $repository = resolve(ConceptsRepository::class);
        return $repository->getConceptById($this->conceptId)?->IDMoneda;
    }

    private function calculateAdjustedUnitPrice(?float $unitPrice, ?float $iva): ?float
    {
        if ($unitPrice === null || $iva === null) {
            return $unitPrice;
        }

        if ($this->applyVat && $this->user->usesFinalPriceWithVAT()) {
            return $unitPrice / (1 + $iva / 100);
        }

        return $unitPrice;
    }
}
