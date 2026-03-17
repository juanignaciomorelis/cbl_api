<?php

namespace App\Repositories\Mssql;

use App\Models\Training;
use Illuminate\Support\Collection;

class TrainingRepository
{

    /**
     * Get all trainings or search by query when provided.
     *
     * @param string|null $query
     * @return Collection
     */
    public function get(?string $query = null): Collection
    {
        $builder = $this->baseQuery();

        if (!empty($query)) {
            $builder->where('Titulo', 'like', '%' . $query . '%');
        }

        return $builder->orderBy('FechaInicio')->get();
    }

    public function findById(int $id): ?Training
    {
        return $this->baseQuery()
            ->where('IDCapacitacion', $id)
            ->first();
    }

    public function next(): ?Training
    {
        return $this->baseQuery()
            ->orderBy('FechaInicio')
            ->first();
    }

    private function baseQuery()
    {
        return Training::where('FechaInicio', '>=', now()->startOfDay())
            ->where('Activo', 1);
    }
}
