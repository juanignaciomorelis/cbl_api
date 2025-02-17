<?php

namespace App\Http\Services;

use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\CategoriesRepository;

class CategoryService extends Service
{

    public function __construct()
    {
        parent::__construct();
    }

    public function getCategories(array $queryParams = [], $isAdditional = false, $userAdditional = null)
    {

        $this->defaultLimit($queryParams['limit'] ?? null);
        $categoriasRepository = new CategoriesRepository(JWTAuth::id(),JWTAuth::country());
        $query = $categoriasRepository->getCategories($queryParams);

        if ($queryParams['paginate'] ?? null) {
            return $query->paginate($this->limit);
        }

        return $query->limit((int)$this->limit)->get();
    }


}