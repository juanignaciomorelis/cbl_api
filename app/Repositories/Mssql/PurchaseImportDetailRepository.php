<?php

namespace App\Repositories\Mssql;

use App\Enums\InventoryValuationEnum;
use App\Exceptions\ContabiliumException;
use App\Models\ConfiguracionUsuario;
use App\Models\PurchaseImportDetail;
use Illuminate\Database\Eloquent\Builder;

class PurchaseImportDetailRepository
{
    /**
     * @throws \Throwable
     */
    public function getPurchasesImportDetailByInventoryValuation(?ConfiguracionUsuario $userConfig, ?int $conceptId, int $inventoryId): array
    {
        throw_if($this->isInvalidUserConfig($userConfig), new ContabiliumException("INVENTORY_VALUATION_METHOD_ERROR"));
        return $this->queryPurchaseImportDetail($userConfig, $conceptId, $inventoryId)->get();
    }

    private function queryPurchaseImportDetail(?ConfiguracionUsuario $userConfig, ?int $conceptId, int $inventoryId)
    {
        return PurchaseImportDetail::with('dispatch')
            ->where('IDInventario', $inventoryId)
            ->where('IDConcepto', $conceptId)
            ->whereHas('dispatch', function(Builder $query) use($userConfig) {
                $this->applyDispatchOrder($query, $userConfig);
            });
    }

    private function applyDispatchOrder(Builder $query, ?ConfiguracionUsuario $userConfig): void
    {
        if (in_array($userConfig->Valor, [InventoryValuationEnum::FIFO->value, InventoryValuationEnum::PPP->value])) {
            $query->orderBy('FechaDespacho');
        }
        if ($userConfig->Valor === InventoryValuationEnum::LIFO->value ) {
            $query->orderBy('FechaDespacho', 'DESC');
        }
    }

    private function isInvalidUserConfig(?ConfiguracionUsuario $userConfig): bool
    {
        return is_null($userConfig) || !in_array($userConfig->Valor, [InventoryValuationEnum::FIFO->value, InventoryValuationEnum::PPP->value, InventoryValuationEnum::LIFO->value]);
    }
}