<?php

namespace App\Http\Services;

use App\Repositories\Mssql\PaymentRepository;

class PaymentService
{
    public function __construct(private PaymentRepository $repository)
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

    public function create($payload)
    {
        return $this->repository->create($payload);
    }

    public function update($id, $payload)
    {
        return $this->repository->update($id, $payload);
    }

    public function delete($id)
    {
        return $this->repository->delete($id);
    }
}