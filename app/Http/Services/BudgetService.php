<?php

namespace App\Http\Services;

use App\Repositories\Mssql\BudgetRepository;
use App\Exceptions\ContabiliumException;

class BudgetService extends Service
{
    private BudgetRepository $budgetRepository;

    public function __construct(BudgetRepository $budgetRepository)
     {
         $this->budgetRepository = $budgetRepository;
     }

     public function getBudgets(array $queryParams = []){
         $this->defaultLimit($queryParams['limit'] ?? null);

         $query = $this->budgetRepository->getBudgets($queryParams);
         if ($queryParams['paginate'] ?? null){
             return $query->paginate($this->limit);
         }

         return $query->limit($this->limit)->get();
     }

    public function getBudget($id)
    {
        $budget = $this->budgetRepository->getBudget($id);
        if (!$budget) throw new ContabiliumException('BUDGET_NOT_FOUND');
        return $budget;
    }

    public function delete($id)
    {
        $budget = $this->budgetRepository->getBudget($id);
        if (!$budget) throw new ContabiliumException('BUDGET_NOT_FOUND');
        return $this->budgetRepository->delete($id);
    }
}