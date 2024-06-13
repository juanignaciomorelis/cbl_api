<?php

namespace App\Http\Services;

use App\Contracts\Person;
use App\Repositories\Mssql\PersonaRepository;

class ProviderService extends Service implements Person
{

    public function __construct(
        private readonly PersonaRepository $personRepo
    )
    {
    }

    /**
     * Get providers based on query parameters.
     *
     * @param array $queryParams The query parameters.
     *
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator|\Illuminate\Database\Eloquent\Collection The paginated results or the collection.
     */
    public function get($queryParams)
    {
        $query = $this->personRepo->getProviders($queryParams);

        if ($queryParams['paginate'] ?? null && filter_var($queryParams['paginate'], FILTER_VALIDATE_BOOLEAN))
            return $query->paginate($queryParams['limit'] ?? 15);

        return $query->get();
    }

    /**
     * Show the provider based on the given ID.
     *
     * @param int $id The ID of the provider.
     *
     * @return \Illuminate\Database\Eloquent\Collection The collection of providers.
     */
    public function show($id)
    {
        return $this->personRepo->getById($id)->provider()->first();
    }
}