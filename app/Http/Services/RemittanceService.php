<?php

namespace App\Http\Services;

use App\Repositories\Mssql\RemittanceRepository;

class RemittanceService extends Service
{
    public function __construct(private readonly RemittanceRepository $remittanceRepository)
    {
        parent::__construct();
    }

    /**
     * Retrieves remittances based on the given query parameters.
     *
     * @param array $queryParams The query parameters.
     * @return mixed The remittances.
     */
    public function getRemittances(array $queryParams = [])
    {
        $this->defaultLimit($queryParams['limit'] ?? null);

        $query = $this->remittanceRepository->getAll($queryParams);
        if ($queryParams['paginate'] ?? null) {
            return $query->paginate($this->limit);
        }

        return $query->limit($this->limit)->get();
    }

    /**
     * Get a remittance by its ID.
     *
     * @param int $id The ID of the remittance.
     * @return \Illuminate\Database\Eloquent\Model|null The remittance model if found, null otherwise.
     */
    public function getRemittanceById($id): ?\Illuminate\Database\Eloquent\Model
    {
        return $this->remittanceRepository->getById($id);
    }
}