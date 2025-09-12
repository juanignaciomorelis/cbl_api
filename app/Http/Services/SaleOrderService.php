<?php

namespace App\Http\Services;

use App\Domain\Services\Stock\Contracts\StockServiceFactoryInterface;
use App\Exceptions\ContabiliumException;
use App\Models\Usuario;
use App\Repositories\Mssql\SaleOrderRepository;
use Illuminate\Database\Eloquent\Collection;

class SaleOrderService
{
    public function __construct(private SaleOrderRepository $repository)
    {
    }

    public function getAll($queryParams = [])
    {
        return $this->repository->getAll($queryParams);
    }

    public function getById($id)
    {
        return $this->repository->getById($id);
    }

    public function create($store)
    {
        return $this->repository->create($store);
    }

    public function update($id, $data)
    {
        return $this->repository->update($id, $data);
    }

    public function delete($id)
    {
        return $this->repository->delete($id);
    }

    public function getByCustomerId(int $customerId)
    {
        return $this->repository->getByCustomerId($customerId);
    }


    /**
     * @throws \Throwable
     */
    public function updateReservations(
        StockServiceFactoryInterface $factory,
        Usuario                      $user,
        int                          $saleOrderId,
        string                       $extraLog,
        bool                         $addition = true,
        bool                         $notifyIntegration = false
    ): void
    {
        $saleOrder = $this->repository->getById($saleOrderId);
        throw_if(!$saleOrder, new ContabiliumException('SALES_ORDER_NOT_FOUND'));

        $isFullFilment = !empty($saleOrder->TipoEnvio) && strtolower($saleOrder->TipoEnvio) == 'fulfillment';
        [$listConceptAdd, $listConceptSub] = $this->getConcepts($saleOrder->saleOrderDetail, $addition);

        $stockModifier = $factory->createStockModifier();
        $description = 'Actualizacion reserva #' . $saleOrderId . ' ' . $extraLog;
        $inventoryId = $saleOrder->IDInventario ?? null;
        $integrationId = $saleOrder->IDIntegracion ?? null;
        $stockModifier->modifyReservation(
            $user,
            $addition ? $listConceptAdd : $listConceptSub,
            $description,
            $inventoryId,
            $addition,
            $integrationId,
            $isFullFilment,
            $notifyIntegration
        );
    }

    private function getConcepts(Collection $saleOrderDetails, bool $addition): array
    {
        $listConceptAdd = [];
        $listConceptSub = [];

        foreach ($saleOrderDetails as $detail) {
            if ($detail->StockReservado && !empty($detail->IDConcepto)) {
                $this->updateDetail($detail, $addition, $listConceptAdd, $listConceptSub);
            } elseif ($addition && !$detail->StockReservado && $detail->IDConcepto) {
                $listConceptAdd[] = ['IDConcepto' => $detail->IDConcepto, 'Cantidad' => $detail->Cantidad];
                $detail->update(['StockReservado' => true]);
            }
        }

        return [$listConceptAdd, $listConceptSub];
    }

    private function updateDetail($detail, bool $addition, &$listConceptAdd, &$listConceptSub): void
    {
        if ($addition) {
            $listConceptAdd[] = ['IDConcepto' => $detail->IDConcepto, 'Cantidad' => $detail->Cantidad];
            $detail->StockReservado = true;
        } else {
            $listConceptSub[] = ['IDConcepto' => $detail->IDConcepto, 'Cantidad' => $detail->Cantidad];
            $detail->StockReservado = false;
        }
        $detail->save();
    }
}
