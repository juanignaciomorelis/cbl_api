<?php

namespace App\Repositories\Mssql;

use App\Models\ReceiptDetailPurchaseImportDetail;
use Illuminate\Database\Eloquent\Builder;

class ReceiptDetailPurchaseImportDetailRepository
{

    public function create(array $data): ReceiptDetailPurchaseImportDetail
    {
        return ReceiptDetailPurchaseImportDetail::create($data);
    }
    public function calculateDispatchesToUse($receiptDetail, int $inventoryId, $purchasesImportDetail): array
    {
        $purchasesDetail = [];
        $purchaseDetails = $this->getReceiptDetailPurchaseImportDetails($receiptDetail, $inventoryId);
        $remainingQuantityToShip = $receiptDetail->Cantidad;

        foreach ($purchasesImportDetail as $purchaseDetail) {
            $quantityAvailable = $this->calculateQuantityAvailableInShipment($purchaseDetails, $purchaseDetail);

            if ($quantityAvailable > 0) {
                $this->addPurchaseDetail($purchasesDetail, $purchaseDetail, $receiptDetail, $remainingQuantityToShip, $quantityAvailable);
            }

            if ($quantityAvailable < $remainingQuantityToShip) {
                $remainingQuantityToShip -= $quantityAvailable;
            } else {
                break;
            }
        }

        return $purchasesDetail;
    }

    private function calculateQuantityAvailableInShipment($purchaseDetails, $purchaseDetail)
    {
        $quantitySold = $purchaseDetails
            ->where('IDComprasImportacionDetalle', $purchaseDetail->IDComprasImportacionDetalle)
            ->sum('CantidadVendida');
        return $purchaseDetail->Cantidad - $quantitySold;
    }

    private function addPurchaseDetail(&$purchasesDetail, $purchaseDetail, $receiptDetail, &$remainingQuantityToShip, $quantityAvailable)
    {
        $purchasesDetail[] = [
            'IDComprasImportacionDetalle' => $purchaseDetail->IDComprasImportacionDetalle,
            'IDComprobantesDetalle' => $receiptDetail->IDComprobantesDetalle,
            'IDComprobante' => $receiptDetail->IDComprobante,
            'CantidadVendida' => min($remainingQuantityToShip, $quantityAvailable)
        ];
    }

    private function getReceiptDetailPurchaseImportDetails($receiptDetail, int $inventoryId): array|\Illuminate\Database\Eloquent\Collection|\LaravelIdea\Helper\App\Models\_IH_MasterModel_C
    {
        return ReceiptDetailPurchaseImportDetail::with('purchaseImportDetail')
            ->whereHas('purchaseImportDetail', function(Builder $query) use($receiptDetail, $inventoryId) {
                $query->where('IDConcepto', $receiptDetail->IDConcepto)
                    ->where('IDInventario', $inventoryId);
            })->get();
    }
}