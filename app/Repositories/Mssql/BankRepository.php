<?php

namespace App\Repositories\Mssql;

use App\Models\BaseBank;
use Illuminate\Database\Eloquent\Builder;

class BankRepository extends BaseBank{

    public function __construct(){parent::__construct();}    

    public function getBanks(array $queryParams = []) : Builder{
        $banks = BaseBank::query();
        $banks->active();
        $banks->when($queryParams["search"] ?? null, fn(Builder $q) : Builder => $q->search($queryParams["search"]));
        $banks->orderBy('Nombre');
        return $banks;
    }

}