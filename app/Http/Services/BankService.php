<?php

namespace App\Http\Services;

use App\Http\Services\Service;
use App\Repositories\Mssql\BankRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class BankService extends Service{

    public function __construct(public BankRepository $repository){}

    public function getBanks(array $queryParams = []) : Collection|LengthAwarePaginator{
        $this->maxLimit($queryParams["limit"] ?? null);

        $query = $this->repository->getBanks($queryParams);

        if($queryParams["paginate"] ?? null) return $query->paginate($this->limit);
        return $query->limit($this->limit)->get();
    }
    
}