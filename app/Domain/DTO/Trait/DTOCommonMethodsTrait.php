<?php

namespace App\Domain\DTO\Trait;

use App\Models\CondicionesVenta;
use App\Repositories\Mssql\CondicionesVentaRepository;
use App\Repositories\Mssql\UsuarioAdicionalRepository;
use Illuminate\Support\Str;

trait DTOCommonMethodsTrait
{
    /**
     * @return CondicionesVenta|null
     */
    private function getSalesCondition(): ?CondicionesVenta
    {
        $salesConditionID = $this->salesConditionID ?? null;
        $salesCondition = $this->salesCondition ?? null;

        $salesConditionRepository = new CondicionesVentaRepository($this->userId, $this->country);
        return $salesConditionRepository->getCondition(
            $salesConditionID,
            $salesCondition ? Str::ucfirst($salesCondition) : null);
    }

    /**
     * @return float|null
     */
    private function getCommission(): ?float
    {
        if (!isset($this->sellerID) && !isset($this->additionalUserId)) {
            return null;
        }

        $userId = $this->sellerID ?? $this->additionalUserId;
        return (new UsuarioAdicionalRepository($userId, $this->country))->getCommission();
    }
}