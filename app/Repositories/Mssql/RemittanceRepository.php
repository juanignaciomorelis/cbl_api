<?php

namespace App\Repositories\Mssql;

use App\Models\Remittance;
use Illuminate\Database\Eloquent\Builder;

class RemittanceRepository
{
    public function __construct(private Remittance $remittance)
    {
    }

    /**
     * Retrieves all remittances with optional filters.
     *
     * @param array $filters The optional filters to apply.
     *
     * @return Illuminate\Database\Eloquent\Collection The collection of remittances.
     */
    public function getAll(array $filters = [])
    {
        return $this->remittance->with(['person'])
            ->when(! empty($filters['search']), function (Builder $query) use ($filters) {
                $query->whereHas('person', function (Builder $query) use ($filters) {
                    $query->where('RazonSocial', 'like', "%{$filters['search']}%")
                        ->orWhere('NombreFantansia', 'like', "%{$filters['search']}%")
                        ->orWhere('NroDocumento', $filters['search']);
                })->orWhere('Numero', $filters['search']);
            })->when(!empty($filters['period']) && $filters['period'] != '-1', function (Builder $query) use ($filters) {
                $query->where('FechaAlta', '>=', now()->subDays($filters['period']));
            })->when(!empty($filters['period']) && $filters['period'] == '-1' && !empty($filters['from']) && !empty($filters['to']), function (Builder $query) use ($filters) {
                $query->whereBetween('FechaAlta', [
                    \Carbon\Carbon::createFromFormat('d/m/Y', $filters['from'])->startOfDay(),
                    \Carbon\Carbon::createFromFormat('d/m/Y', $filters['to'])->endOfDay()
                ]);
            })->orderBy($filters['orderBy'] ?? 'FechaAlta', $filters['order'] ?? 'DESC')
            ->configQuery($filters);
    }

    /**
     * Retrieves a remittance by its ID.
     *
     * @param int $id The ID of the remittance.
     *
     * @return \Illuminate\Database\Eloquent\Model|null The remittance model if found, null otherwise.
     */
    public function getById(int $id): ?\Illuminate\Database\Eloquent\Model
    {
        return $this->remittance->find($id);
    }
}