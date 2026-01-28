<?php

namespace App\Repositories\Mssql;

use App\Models\SaleOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class SaleOrderRepository
{
    private int $limit;

    public function getAll(array $filters = [])
    {
        $this->setLimit($filters['limit'] ?? null);

        $query = SaleOrder::with(['buyerPerson', 'receipt', 'inventory', 'integration',]);
        $query->when(! empty($filters['search']), function (Builder $query) use ($filters) {
            $query->where('NombreComprador', 'like', "%{$filters['search']}%")
                ->orWhere('ApellidoComprador', 'like', "%{$filters['search']}%")
                ->orWhere('ApodoComprador', 'like', "%{$filters['search']}%")
                ->orWhere('NroOrden', $filters['search']);
        })
            ->when(!empty($filters['status']), fn(Builder $query) => $query->where('Estado', $filters['status']))
            ->when(!empty($filters['shippingType']), fn(Builder $query) => $query->where('TipoEnvio', $filters['shippingType']))
            ->when(!empty($filters['shippingStatus']), fn(Builder $query) => $query->where('EstadoEnvio', $filters['shippingStatus']))
            ->when(!empty($filters['period']) && $filters['period'] != '-1', function (Builder $query) use ($filters) {
                $query->where('FechaCreacion', '>=', now()->subDays($filters['period']));
             })
            ->when(!empty($filters['period']) && $filters['period'] == '-1' && !empty($filters['from']) && !empty($filters['to']), function (Builder $query) use ($filters) {
                $query->whereBetween('FechaCreacion', [
                    \Carbon\Carbon::createFromFormat('d/m/Y', $filters['from'])->startOfDay(),
                    \Carbon\Carbon::createFromFormat('d/m/Y', $filters['to'])->endOfDay()
                ]);
            })
            ->orderBy($filters['orderBy'] ?? 'FechaCreacion', $filters['order'] ?? 'DESC')
            ->configQuery($filters);


        if (isset($filters['paginate']) && $filters['paginate']){
            return $query->paginate($this->limit);
        }

        return $query->limit($this->limit)->get();
    }

    public function getById($id)
    {
        return SaleOrder::with(['buyerPerson', 'receipt', 'inventory', 'integration', 'saleOrderDetail'])
            ->lockForUpdate()
            ->findOrFail($id);
    }

    public function create($data)
    {
        return SaleOrder::create($data);
    }

    public function update($id, $data)
    {
        $model = SaleOrder::findOrFail($id);
        $model->update($data);
        return $model;
    }

    public function delete($id)
    {
        $model = SaleOrder::findOrFail($id);
        $model->delete();
        return true;
    }

    /**
     * Unlink the sale orders by the given IDs.
     *
     * @param int|null $beforeSaleOrderId The before sale order ID.
     * @param int|null $afterSaleOrderId The after sale order ID.
     * @param int|null $receiptId The receipt ID.
     * @return void
     */
    public function unlinkOrders(?int $beforeSaleOrderId, ?int $afterSaleOrderId, ?int $receiptId): void
    {
        if (!$this->shouldUnlinkOrders($beforeSaleOrderId, $afterSaleOrderId, $receiptId)) {
            return;
        }

        DB::transaction(function() use ($receiptId) {

            $saleOrders = SaleOrder::where('IDComprobante', $receiptId)
                ->lockForUpdate()
                ->get();

            if ($saleOrders->isEmpty()) {
                return;
            }

            $ids = $saleOrders->pluck('IDOrdenVenta')->toArray();

            SaleOrder::query()
                ->whereIn('IDOrdenVenta', $ids)
                ->lockForUpdate()
                ->update([
                    'IDComprobante' => null,
                    'Estado' => 'Pendiente'
                ]);
        });
    }

    public function finalizeSaleOrder(int $userId, int $saleOrderId, int $receiptId): void
    {
        DB::transaction(function () use ($userId, $saleOrderId, $receiptId) {
            SaleOrder::query()
                ->where('IDOrdenVenta', $saleOrderId)
                ->where('IDUsuario', $userId)
                ->lockForUpdate()
                ->update([
                    'Estado' => 'Finalizada',
                    'IDComprobante' => $receiptId,
                ]);
        });
    }

    public function getByCustomerId(int $customerId)
    {
        return SaleOrder::select('IDOrdenVenta', 'NroOrden')
            ->where('IDPersonaComprador', $customerId)
            ->where('Estado', 'Pendiente')
            ->orderBy('NroOrden', 'desc')
            ->get()
            ->map(fn($saleOrder) => [
                'id' => (int)$saleOrder->IDOrdenVenta,
                'number' => $saleOrder->NroOrden,
            ]);
    }

    /**
     * Set the limit for the query results.
     *
     * @param int|null $limit The limit for the query results.
     * @return void
     */
    private function setLimit($limit = null): void
    {
        $defaultLimit = config('contabilium.pagination.default');
        $maxLimit = config('contabilium.pagination.max-limit');

        $limit = (is_null($limit) || $limit <= 0) ? $defaultLimit : $limit;
        $this->limit = min($limit, $maxLimit);
    }

    private function shouldUnlinkOrders(?int $beforeSaleOrderId, ?int $afterSaleOrderId, ?int $receiptId): bool
    {
        return !empty($beforeSaleOrderId) && !empty($afterSaleOrderId)
            && !empty($receiptId) && $beforeSaleOrderId !== $afterSaleOrderId;
    }
}
