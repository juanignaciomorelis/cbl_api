<?php

namespace App\Repositories\Mssql;

use App\Models\Shopping;
use Illuminate\Database\Eloquent\Builder;

class ShoppingRepository
{
    private int $limit;


    /**
     * Get all records based on specified filters.
     *
     * @param array $filters The filters to apply.
     * @return \Illuminate\Support\Collection|\Illuminate\Pagination\LengthAwarePaginator The list of records.
     */
    public function getAll(array $filters = [])
    {
        $this->setLimit($filters['limit'] ?? null);

        $query = Shopping::query();

        $query->with(['person'])->when(!empty($filters['search']), function (Builder $query) use ($filters) {
            $search = $filters['search'];

            $query->when(preg_match('/^\d{5}-\d{8}$/', $search), function (Builder $query) use ($search) {
                // Si el formato es válido, buscar solo en NroFactura
                $query->where('NroFactura', $search);
            }, function (Builder $query) use ($search) {
                // Si el formato no es válido, realizar la búsqueda habitual
                $query->where(function (Builder $query) use ($search) {
                    $query->whereHas('person', function (Builder $query) use ($search) {
                        $query->where('RazonSocial', 'like', "%{$search}%")
                            ->orWhere('NombreFantansia', 'like', "%{$search}%")
                            ->orWhere('NroDocumento', $search);
                    });
                });
            });
        })->when(!empty($filters['period']) && $filters['period'] != '-1', function (Builder $query) use ($filters) {
            $query->where('FechaEmision', '>=', now()->subDays($filters['period']));
        })->when(!empty($filters['period']) && $filters['period'] == '-1' && !empty($filters['from']) && !empty($filters['to']), function (Builder $query) use ($filters) {
            $query->whereBetween('FechaEmision', [
                \Carbon\Carbon::createFromFormat('d/m/Y', $filters['from'])->startOfDay(),
                \Carbon\Carbon::createFromFormat('d/m/Y', $filters['to'])->endOfDay()
            ]);
        })->orderBy($filters['orderBy'] ?? 'FechaEmision', $filters['order'] ?? 'DESC')
            ->configQuery($filters);

        if (isset($filters['paginate']) && $filters['paginate']){
            return $query->paginate($this->limit);
        }

        return $query->limit($this->limit)->get();
    }

    /**
     * Get a record by its ID.
     *
     * @param int $id The ID of the record.
     * @return \Illuminate\Database\Eloquent\Model|null The record if found, otherwise null.
     */
    public function getById(int $id): ?\Illuminate\Database\Eloquent\Model
    {
        return Shopping::find($id);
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
