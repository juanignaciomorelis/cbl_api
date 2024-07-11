<?php

namespace App\Http\Services;

use App\Repositories\Mssql\SaleOrderRepository;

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
}