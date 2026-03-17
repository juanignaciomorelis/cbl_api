<?php

namespace App\Http\Services;

use App\Models\Training;
use App\Repositories\Mssql\TrainingRepository;
use Illuminate\Support\Collection;

class TrainingService
{
    public function __construct(private TrainingRepository $repository)
    {

    }

    /**
     * Get trainings or search by query when $query is provided.
     * Delegates to repository->get to centralize data access.
     *
     * @param string|null $query
     * @return Collection
     */
    public function getTrainings(?string $query = null): Collection
    {
        return $this->repository->get($query);
    }

    public function nextTraining(): ?Training
    {
        return $this->repository->next();
    }
}
