<?php

namespace App\Repositories\Mssql;

use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;

class PaymentRepository
{
    private int $limit;

    /**
     * Get all payments based on the provided filters.
     *
     * @param array $filters The filters to apply.
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator|\Illuminate\Database\Eloquent\Collection The paginated results or collection of payments.
     */
    public function getAll($filters)
    {
        $this->setLimit($filters['limit'] ?? null);

        $query = Payment::query();

        $query->when(! empty($filters['search']), function (Builder $query) use ($filters) {
            $query->whereHas('person', function (Builder $query) use ($filters) {
                $query->where('RazonSocial', 'like', "%{$filters['search']}%")
                    ->orWhere('NombreFantansia', 'like', "%{$filters['search']}%")
                    ->orWhere('NroDocumento', $filters['search']);
            })->when(is_int($filters['search']), fn (Builder $query) => $query->orWhere('NroPago', $filters['search']));
        })->when(!empty($filters['period']) && $filters['period'] != '-1', function (Builder $query) use ($filters) {
            $query->where('FechaPago', '>=', now()->subDays($filters['period']));
        })->when(!empty($filters['period']) && $filters['period'] == '-1' && !empty($filters['from']) && !empty($filters['to']), function (Builder $query) use ($filters) {
            $query->whereBetween('FechaPago', [
                \Carbon\Carbon::createFromFormat('d/m/Y', $filters['from'])->startOfDay(),
                \Carbon\Carbon::createFromFormat('d/m/Y', $filters['to'])->endOfDay()
            ]);
        })->orderBy($filters['orderBy'] ?? 'FechaPago', $filters['order'] ?? 'DESC')
            ->configQuery($filters);

        if (isset($filters['paginate']) && $filters['paginate']){
            return $query->paginate($this->limit);
        }

        return $query->limit($this->limit)->get();
    }

    /**
     * Get the payment with the specified ID.
     *
     * @param int $id The ID of the payment.
     * @return \Illuminate\Database\Eloquent\Model The payment model.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the payment with the specified ID is not found.
     */
    public function getById($id)
    {
        return Payment::find($id);
    }

    /**
     * Create a new payment with the provided data.
     *
     * @param array $data The data for the payment.
     * @return \App\Models\Payment The created payment.
     */
    public function create($data)
    {
        return Payment::create($data);
    }

    /**
     * Update the payment record.
     *
     * @param int $id The ID of the payment to update.
     * @param array $data The data to update the payment with.
     * @return \Illuminate\Database\Eloquent\Model The updated payment model.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException When the payment with the given ID is not found.
     */
    public function update($id, $data)
    {
        $model = Payment::findOrFail($id);
        $model->update($data);
        return $model;
    }

    /**
     * Delete payment based on the provided ID.
     *
     * @param int $id The ID of the payment to delete.
     * @return bool Returns true if the payment is successfully deleted.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function delete($id)
    {
        $model = Payment::findOrFail($id);
        $model->delete();
        return true;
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
}