<?php

namespace App\Rules\Receipt;

use App\Enums\ChannelEnum;
use App\Enums\ReceiptTypeEnum;
use App\Models\Concept;
use App\Models\Usuario;
use App\Repositories\Mssql\ConceptsRepository;
use App\Repositories\Mssql\ReceiptDetailRepository;
use App\Repositories\Mssql\ReceiptRepository;
use App\Repositories\Mssql\StockConceptRepository;
use Illuminate\Contracts\Validation\Rule;
use Illuminate\Support\Collection;

class ValidInventory implements Rule
{
    /**
     * @var Collection<int, array<string, mixed>>
     */
    private Collection $items;
    private string $message = '';

    /**
     * @param Usuario|null $user
     * @param int|null $receiptId
     * @param array<int, array<string, mixed>>|null $items
     * @param string|null $channel
     * @param string|null $type
     */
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
        if (empty($value)) {
            return true;
        }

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

    /**
     * @param array<int, array<string, mixed>>|null $items
     * @return Collection<int, array<string, mixed>>
     */
    private function groupItems(?array $items): Collection
    {
        return collect($items)->filter(fn($item) => isset($item['conceptId']) && isset($item['conceptType']) && $item['conceptType'] != 'S')
            ->groupBy('conceptId')
            ->map(fn($group) => [
                'conceptId' => $group->first()['conceptId'],
                'quantity' => $group->sum('quantity'),
                'concept' => $group->first()['code'],
            ]);
    }

    /**
     * @param int $inventoryId
     * @return array<int, string>
     */
    private function getProdWithoutStock(int $inventoryId): array
    {
        $prodWithoutStock = [];

        foreach ($this->items as $item) {
            $concept = resolve(ConceptsRepository::class)->getConceptById($item['conceptId']);

            if ($concept) {
                $prodWithoutStock = array_merge($prodWithoutStock, $this->validateConceptStock($inventoryId, $concept, $item['quantity']));
            }
        }

        return array_filter($prodWithoutStock);
    }

    /**
     * @param int $inventoryId
     * @param Concept $concept
     * @param float $quantity
     * @return array<int, string>
     */
    private function validateConceptStock(int $inventoryId, Concept $concept, float $quantity): array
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

    /**
     * @param int $inventoryId
     * @param int $conceptId
     * @param float $itemQuantity
     * @param string $itemConcept
     * @return string|null
     */
    private function validateStock(int $inventoryId, int $conceptId, float $itemQuantity, string $itemConcept): ?string
    {
        $stock = $this->calculateAvailableStock($inventoryId, $conceptId);
        $adjustedStock = $this->adjustStockForPreviousReceipt($stock, $inventoryId, $conceptId);
        return $this->isStockInsufficient($adjustedStock, $itemQuantity) ? $itemConcept : null;
    }

    /**
     * @param int $inventoryId
     * @param int $conceptId
     * @return float
     */
    private function calculateAvailableStock(int $inventoryId, int $conceptId): float
    {
        $item = resolve(StockConceptRepository::class)->getStock($inventoryId, $conceptId);
        return $item ? $item->Stock - $item->Reserva : 0;
    }

    /**
     * @param float $stock
     * @param int $inventoryId
     * @param int $conceptId
     * @return float
     */
    private function adjustStockForPreviousReceipt(float $stock, int $inventoryId, int $conceptId): float
    {
        if (!$this->receiptId) {
            return $stock;
        }
        $prevQuantity = resolve(ReceiptDetailRepository::class)->getPreviousQuantity($conceptId, $this->receiptId) ?? 0;
        $prevInventory = resolve(ReceiptRepository::class)->getReceiptsById($this->receiptId)->IDInventario;

        return $inventoryId === $prevInventory ? $stock + $prevQuantity : $stock;
    }

    /**
     * @param float $stock
     * @param float $itemQuantity
     * @return bool
     */
    private function isStockInsufficient(float $stock, float $itemQuantity): bool
    {
        return $stock < $itemQuantity;
    }

    /**
     * @return bool
     */
    private function isPassingCase(): bool
    {
        return $this->hasValidChannel()
            || ReceiptTypeEnum::isCreditNote($this->type)
            || $this->hasValidItems()
            || $this->canSellWithoutStock();
    }

    /**
     * @return bool
     */
    private function hasValidChannel(): bool
    {
        return empty($this->channel) || in_array(strtolower($this->channel), ChannelEnum::values());
    }

    /**
     * @return bool
     */
    private function hasValidItems(): bool
    {
        return $this->items->isEmpty() || $this->items->filter(fn($item) => isset($item['conceptId']))->isEmpty();
    }

    /**
     * @return bool
     */
    private function canSellWithoutStock(): bool
    {
        return !empty($this->user) && $this->user->VenderSinStock;
    }

    /**
     * @param array<int, string> $prodWithoutStock
     * @return string
     */
    private function generateStockErrorMessage(array $prodWithoutStock): string
    {
        if (count($prodWithoutStock) === 1) {
            return 'El producto ' . $prodWithoutStock[0] . ' no tiene stock suficiente en el inventario seleccionado.';
        }

        return 'Los productos ' . implode(', ', $prodWithoutStock) . ' no tienen stock suficiente en el inventario seleccionado.';
    }
}
