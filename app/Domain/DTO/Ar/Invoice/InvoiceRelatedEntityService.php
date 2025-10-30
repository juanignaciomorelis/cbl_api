<?php

namespace App\Domain\DTO\Ar\Invoice;

use App\Repositories\Mssql\CategoriesRepository;
use App\Repositories\Mssql\ConceptsRepository;
use App\Repositories\Mssql\PlanDeCuentaRepository;

class InvoiceRelatedEntityService
{
    public function __construct(
        private readonly ConceptsRepository $conceptsRepository,
        private readonly CategoriesRepository $categoriesRepository,
        private readonly PlanDeCuentaRepository $accountPlanRepository
    )
    {
    }

    public function getConceptById(int $conceptId): ?object
    {
        return $this->conceptsRepository->getConceptById($conceptId);
    }

    public function getWeightedAveragePrice(int $conceptId): float
    {
        return $this->conceptsRepository->getWeightedPrice("dbo.ObtenerPrecioMedioPonderado", $conceptId, now());
    }

    public function getCategoryById(int $categoryId): ?object
    {
        return $this->categoriesRepository->getCategoryById($categoryId);
    }

    public function getAccountPlanById(int $accountPlanId): ?object
    {
        return $this->accountPlanRepository->getAccountPlanById($accountPlanId);
    }
}

