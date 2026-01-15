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
        private readonly bool $fromSaleOrder = false,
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

        $prodWithoutStock = $this->getProdWithoutStockBatch($value);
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
        return collect($items)
            ->filter(fn($item) => isset($item['conceptId']))
            ->groupBy('conceptId')
            ->map(fn($group) => [
                'conceptId' => $group->first()['conceptId'],
                'quantity' => $group->sum('total'), // 'total' contiene la cantidad
                'concept' => $group->first()['concept'], // 'concept' contiene el código/descripción
                'fromSaleOrder' => $group->first()['fromSaleOrder'] ?? $this->fromSaleOrder,
            ]);
    }

    private function getProdWithoutStockBatch(int $inventoryId): array
    {
        // 1. Obtener todos los conceptIds únicos
        $conceptIds = $this->items->pluck('conceptId')->unique()->toArray();
        $conceptRepository = new ConceptsRepository;

        // 2. UNA query para obtener todos los conceptos
        $concepts = $conceptRepository->getConceptsByIds($conceptIds);

        // 3. Separar productos simples y combos
        $simpleProducts = $concepts->filter(fn($c) => $c->Tipo === 'P');
        $combos = $concepts->filter(fn($c) => $c->Tipo !== 'P');

        // 4. Obtener todos los conceptIds de items de combos en UNA query
        $comboConceptIds = [];
        if ($combos->isNotEmpty()) {
            $comboItems = $conceptRepository->getComboItemsByConceptIds($combos->pluck('IDConcepto')->toArray());
            $comboConceptIds = $comboItems->pluck('IDConceptoItem')->unique()->toArray();
        }

        // 5. Unir todos los conceptIds (simples + combo items)
        $allProductIds = array_unique(array_merge(
            $simpleProducts->pluck('IDConcepto')->toArray(),
            $comboConceptIds
        ));

        // 6. UNA query para obtener todos los stocks
        $stocks = (new StockConceptRepository)->getStockByConceptIds($inventoryId, $allProductIds);

        // 7. Si es edición, UNA query para cantidades previas
        $previousQuantities = [];
        $previousInventoryId = null;
        if ($this->receiptId) {
            $previousQuantities = (new ReceiptDetailRepository)->getPreviousQuantitiesByConceptIds($allProductIds, $this->receiptId);
            $previousInventoryId = (new ReceiptRepository)->getInventoryIdByReceiptId($this->receiptId);
        }

        // 8. Validar stock en memoria
        $prodWithoutStock = [];
        foreach ($this->items as $item) {
            $concept = $concepts->firstWhere('IDConcepto', $item['conceptId']);
            if (!$concept) continue;

            if ($concept->Tipo === 'P') {
                // Validar productos simples
                $result = $this->validateStockInMemory(
                    $inventoryId,
                    $concept->IDConcepto,
                    $item['quantity'],
                    $concept->Codigo,
                    $stocks,
                    $previousQuantities,
                    $previousInventoryId,
                    $item['fromSaleOrder']
                );
                if ($result) $prodWithoutStock[] = $result;
            } else {
                // Validar componentes del combo (sin listar el combo en sí)
                $comboItems = $comboItems ?? $conceptRepository->getComboItemsByConceptIds([$concept->IDConcepto]);

                foreach ($comboItems->where('IDConceptoCombo', $concept->IDConcepto) as $comboItem) {
                    $requiredQty = $item['quantity'] * $comboItem->Cantidad;

                    $result = $this->validateStockInMemory(
                        $inventoryId,
                        $comboItem->IDConceptoItem,
                        $requiredQty,
                        $comboItem->item->Codigo,
                        $stocks,
                        $previousQuantities,
                        $previousInventoryId,
                        $item['fromSaleOrder']
                    );
                    if ($result) $prodWithoutStock[] = $result;
                }
            }
        }

        return array_filter($prodWithoutStock);
    }

    private function validateStockInMemory(
        int $inventoryId,
        int $conceptId,
        float $quantity,
        string $code,
        Collection $stocks,
        array $previousQuantities,
        ?int $previousInventoryId,
        bool $fromSaleOrder
    ): ?string {
        $stockData = $stocks->get($conceptId);
        $stockTotal = $stockData?->Stock ?? 0;
        $reserva = $stockData?->Reserva ?? 0;

        $availableStock = $fromSaleOrder ? $stockTotal : $stockTotal - $reserva;
        $actualStockDelta = $availableStock - $quantity;

        if ($this->receiptId && $inventoryId === $previousInventoryId) {
            $previousQty = $previousQuantities[$conceptId] ?? 0;
            $actualStockDelta = ($availableStock + $previousQty) - $quantity;
        }

        return $actualStockDelta < 0 ? $code : null;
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
        return in_array(strtolower($this->channel), ChannelEnum::values());
    }

    private function hasValidItems(): bool
    {
        return $this->items->isEmpty() || $this->items->filter(fn($item) => isset($item['conceptId']))->isEmpty();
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
