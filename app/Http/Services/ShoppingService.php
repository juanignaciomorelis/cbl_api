<?php

namespace App\Http\Services;

use App\Repositories\Mssql\ShoppingRepository;

class ShoppingService
{
    public function __construct(private ShoppingRepository $repository)
    {
    }

    /**
     * Get all records from the repository.
     *
     * @param array $queryParams The query parameters to filter the records.
     * @return \Illuminate\Pagination\LengthAwarePaginator|\Illuminate\Support\Collection The collection of records retrieved from the repository.
     */
    public function getAll(array $queryParams = []): \Illuminate\Pagination\LengthAwarePaginator|\Illuminate\Support\Collection
    {
        return $this->repository->getAll($queryParams);
    }

    /**
     * Get a record by its ID from the repository.
     *
     * @param int $id The ID of the record.
     * @return \Illuminate\Database\Eloquent\Model|null The record retrieved from the repository, or null if not found.
     */
    public function getById(int $id): ?\Illuminate\Database\Eloquent\Model
    {
        return $this->repository->getById($id);
    }
}