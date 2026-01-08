<?php

namespace App\Rules\Receipt;

use App\Domain\Services\Stock\SaleStockServiceFactory;
use App\Enums\ChannelEnum;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\ConceptsRepository;
use Illuminate\Contracts\Validation\Rule;
use Illuminate\Database\Eloquent\Builder;

class ValidateStockRule implements Rule
{
    private array $failingConcepts = [];

    public function __construct(private readonly array $data)
    {
    }

    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value): bool
    {
        $sellWithoutStock = (bool) JWTAuth::user()->VenderSinStock;
        $channel = $this->getChannel();
        $itemData = $this->getItemData($attribute);

        if ($this->canSellWithoutStock($channel, !$sellWithoutStock)) {
            return true;
        }

        $concept = resolve(ConceptsRepository::class)->getNonServiceConceptById($value);
        if (empty($concept)) {
            return true;
        }

        $payload = $this->buildPayload(
            $concept,
            $this->data['inventoryId'] ?? null,
            $this->data['receiptId'] ?? null,
            $itemData['quantity'],
            $itemData['conceptText'],
            $value
        );

        if (empty($this->data['inventoryId']) || !is_numeric($this->data['inventoryId'])) {
            return true;
        }

        $this->failingConcepts = resolve(SaleStockServiceFactory::class)
            ->createStockOperator()
            ->validateStockAvailability(
                $this->data['receiptId'] ?? null,
                $this->data['inventoryId'] ?? null,
                $payload,
                $sellWithoutStock
            );

        return empty($this->failingConcepts);
    }

    private function getChannel(): string
    {
        return $this->data['channel'] ?? ChannelEnum::POS_WEB->value;
    }

    private function getItemData(string $attribute): array
    {
        $index = explode('.', $attribute)[1];
        return [
            'quantity' => $this->data['items'][$index]['total'] ?? null,
            'conceptText' => $this->data['items'][$index]['concept'] ?? null,
        ];
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message(): string
    {
        if (count($this->failingConcepts) === 1) {
            return 'El producto ' . $this->failingConcepts[0] . ' no tiene stock suficiente en el inventario seleccionado';
        }
        return 'Los productos ' . implode(', ', $this->failingConcepts) . ' no tiene stock suficiente en el inventario seleccionado';
    }

    private function canSellWithoutStock(string $channel, bool $sellWithoutStock): bool
    {
        return ChannelEnum::POS_OFFLINE->equals($channel) && $sellWithoutStock;
    }

    private function buildPayload($concept, $inventoryId, $receiptId, $quantity, $conceptText, $conceptId): array
    {
        $isPhysicalProduct = $concept->Tipo === "P";

        // Detectamos si viene asociado a una orden de venta (saleOrderId) y lo propagamos
        $fromSaleOrder = false;
        if (!empty($this->data['saleOrderId'])) {
            $fromSaleOrder = true;
        } elseif (!empty($this->data['saleOrder']['id'])) {
            $fromSaleOrder = true;
        }

        $payload = [
            'inventoryId' => $inventoryId,
            'receiptId' => $receiptId,
            'quantity' => $quantity,
            'conceptId' => $conceptId,
            'concept' => $conceptText,
            'type' => $concept->Tipo,
            'fromSaleOrder' => $fromSaleOrder,
        ];

        if (!$isPhysicalProduct) {
            $payload['combo'] = $this->buildComboPayload($concept, $inventoryId, $receiptId, $quantity, $fromSaleOrder);
        }

        return [$payload];
    }

    private function buildComboPayload($concept, $inventoryId, $receiptId, $quantity, bool $fromSaleOrder): array
    {
        $comboPayload = [];
        $combos = $concept->combo()
            ->with('item')
            ->whereHas('item', function (Builder $query) {
                $query->where('Tipo', 'P');
            })->get();

        foreach ($combos as $combo) {
            $comboPayload[] = [
                'inventoryId' => $inventoryId,
                'receiptId' => $receiptId,
                'quantity' => (int) $combo->Cantidad * $quantity,
                'conceptId' => $combo->item->IDConcepto,
                'concept' => $combo->item->Codigo,
                'type' => $combo->item->Tipo,
                'fromSaleOrder' => $fromSaleOrder,
            ];
        }

        return $comboPayload;
    }
}
