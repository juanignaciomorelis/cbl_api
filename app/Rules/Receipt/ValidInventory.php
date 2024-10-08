<?php

namespace App\Rules\Receipt;

use App\Enums\ChannelEnum;
use App\Enums\ReceiptTypeEnum;
use App\Models\Usuario;
use App\Repositories\Mssql\ConceptsRepository;
use App\Repositories\Mssql\ReceiptDetailRepository;
use App\Repositories\Mssql\ReceiptRepository;
use App\Repositories\Mssql\StockConceptRepository;
use Illuminate\Contracts\Validation\Rule;
use Illuminate\Support\Collection;

class ValidInventory implements Rule
{
    private Collection $items;
    private string $message = '';

    public function __construct(
        private readonly ?Usuario $user = null,
        private readonly ?int $receiptId = null,
        ?array $items = null,
        private readonly ?string $channel = null,
        private readonly ?string $type = null,
    ) {
        $this->items = $this->groupItems($items);
    }

    public function passes($attribute, $value): bool
    {
        if ($this->isPassingCase()) {
            return true;
        }

        $prodWithoutStock = $this->getProdWithoutStock($value);
        if (!empty($prodWithoutStock)) {
            $this->message = $this->generateStockErrorMessage($prodWithoutStock);
            return false;
        }

        return true;
    }

    public function message(): string
    {
        return $this->message;
    }

    private function groupItems(?array $items): Collection
    {
        return collect($items)->filter(fn($item) => isset($item['concept_id']) && isset($item['concept_type']) && $item['concept_type'] != 'S')
            ->groupBy('concept_id')
            ->map(fn($group) => [
                'concept_id' => $group->first()['concept_id'],
                'quantity' => $group->sum('quantity'),
                'concept' => $group->first()['code'],
            ]);
    }

    private function getProdWithoutStock($inventoryId): array
    {
        $prodWithoutStock = [];

        foreach ($this->items as $item) {
            $concept = resolve(ConceptsRepository::class)->getConceptById($item['concept_id']);

            if ($concept) {
                $prodWithoutStock = array_merge($prodWithoutStock, $this->validateConceptStock($inventoryId, $concept, $item['quantity']));
            }
        }

        return array_filter($prodWithoutStock);
    }

    private function validateConceptStock($inventoryId, $concept, $quantity): array
    {
        $prodWithoutStock = [];

        if ($concept->Tipo === 'P') {
            $prodWithoutStock[] = $this->validateStock($inventoryId, $concept->IDConcepto, $quantity, $concept->Codigo);
        } else {
            $comboConcepts = $concept->combo()
                ->whereHas('concept', fn($query) => $query->where('Tipo', 'P'))
                ->get();

            if ($comboConcepts->isNotEmpty()) {
                foreach ($comboConcepts as $comboConcept) {
                    $prodWithoutStock[] = $this->validateStock(
                        $inventoryId,
                        $comboConcept->IDConceptoItem,
                        $quantity * $comboConcept->Cantidad,
                        $comboConcept->item->codigo
                    );
                }
            }
        }

        return array_filter($prodWithoutStock);
    }

    private function validateStock($inventoryId, $conceptId, $itemQuantity, $itemConcept): ?string
    {
        $stock = $this->calculateAvailableStock($inventoryId, $conceptId);
        $adjustedStock = $this->adjustStockForPreviousReceipt($stock, $inventoryId, $conceptId);
        return $this->isStockInsufficient($adjustedStock, $itemQuantity) ? $itemConcept : null;
    }

    private function calculateAvailableStock($inventoryId, $conceptId): float
    {
        $item = resolve(StockConceptRepository::class)->getStock($inventoryId, $conceptId);
        return $item ? $item->Stock - $item->Reserva : 0;
    }

    private function adjustStockForPreviousReceipt(float $stock, $inventoryId, $conceptId): float
    {
        if (!$this->receiptId) {
            return $stock;
        }
        $prevQuantity = resolve(ReceiptDetailRepository::class)->getPreviousQuantity($conceptId, $this->receiptId);
        $prevInventory = resolve(ReceiptRepository::class)->getReceiptsById($this->receiptId)->IDInventario;

        return $inventoryId === $prevInventory ? $stock + $prevQuantity : $stock;
    }

    private function isStockInsufficient(float $stock, int $itemQuantity): bool
    {
        return $stock < $itemQuantity;
    }

    private function isPassingCase(): bool
    {
        return $this->hasValidChannel()
            || ReceiptTypeEnum::isCreditNote($this->type)
            || $this->hasValidItems()
            || $this->canSellWithoutStock();
    }

    private function hasValidChannel(): bool
    {
        return empty($this->channel) || in_array(strtolower($this->channel), ChannelEnum::values());
    }

    private function hasValidItems(): bool
    {
        return $this->items->isEmpty() || $this->items->filter(fn($item) => isset($item['concept_id']))->isEmpty();
    }

    private function canSellWithoutStock(): bool
    {
        return !empty($this->user) && $this->user->VenderSinStock;
    }

    private function generateStockErrorMessage(array $prodWithoutStock): string
    {
        if (count($prodWithoutStock) === 1) {
            return 'El producto ' . $prodWithoutStock[0] . ' no tiene stock suficiente en el inventario seleccionado.';
        }

        return 'Los productos ' . implode(', ', $prodWithoutStock) . ' no tienen stock suficiente en el inventario seleccionado.';
    }
}
