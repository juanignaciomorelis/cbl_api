<?php

namespace App\Domain\DTO\Trait;

use App\Models\CondicionesVenta;
use App\Repositories\Mssql\CondicionesVentaRepository;
use App\Repositories\Mssql\CurrencyRepository;
use App\Repositories\Mssql\InventariosRepository;
use App\Repositories\Mssql\ReceiptRepository;
use App\Repositories\Mssql\UsuarioAdicionalRepository;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Validator;

trait DTOCommonMethodsTrait
{
    /**
     * @return CondicionesVenta|null
     * @throws \Throwable
     */
    private function getSalesCondition(): ?CondicionesVenta
    {
        $salesConditionID = $this->salesConditionId ?? null;
        $salesCondition = $this->salesCondition ?? null;

        $salesConditionRepository = new CondicionesVentaRepository($this->userId, $this->country);
        $salesConditionModel = $salesConditionRepository->getCondition(
            $salesConditionID,
            $salesCondition ? Str::ucfirst($salesCondition) : null
        );
        $validator = Validator::make(
            ['sales_condition' => $salesConditionModel],
            ['sales_condition' => 'required'],
            ['required' => 'La condición de venta no se encuentra configurada.']
        );

        throw_if($validator->fails(), new ValidationException($validator));
        return $salesConditionModel;
    }

    /**
     * @return float|null
     */
    private function getCommission(): ?float
    {
        if (!isset($this->sellerId) && !isset($this->additionalUserId)) {
            return null;
        }

        $userId = $this->sellerId ?? $this->additionalUserId;
        return (new UsuarioAdicionalRepository($userId, $this->country))->getCommission();
    }

    /**
     * Retrieves the sales condition for the user
     *
     * @throws \Throwable
     */
    private function getUpdatedReceiptNumber(): string
    {
        if (empty($this->id) && ($this->type === 'COT' || $this->type === 'NCT')) {
            return ReceiptRepository::getNextReceiptNumber($this->type, $this->userId, $this->salesPointID);
        }

        return $this->number ?? '0';
    }

    /**
     * Retrieves the updated commission for the user
     *
     * @return string|null
     */
    private function getUpdatedMode(): ?string
    {
        return ($this->type === 'COT' || $this->type === 'NCT') ? 'O' : ($this->mode ?? null);
    }

    /**
     * Retrieves the updated commission for the user
     *
     * @return float The updated commission
     */
    private function getUpdatedExchangeRate(): float
    {
        if (! empty($this->exchangeRate)) {
            return $this->exchangeRate;
        }

        if (CurrencyRepository::isActiveCurrency($this->userId, $this->currencyId) || !empty($this->id)) {
            return $this->exchangeRate;
        }

        return 1;
    }

    /**
     * Retrieves the updated inventory ID for the user
     *
     * @return int The ID of the updated inventory
     * @throws \Throwable
     */
    private function getUpdatedInventory(): int
    {
        $inventory = InventariosRepository::getInventoryByUserAndDefault($this->userId);

        $validator = Validator::make(
            ['inventory' => $inventory],
            ['inventory' => 'required'],
            ['required' => 'Por favor, configure su inventario principal']
        );

        throw_if($validator->fails(), new ValidationException($validator));
        return $inventory->IDInventario;
    }

    /**
     * Retrieves the updated process date based on the mode and type
     *
     * @return string|null The updated process date or null if not applicable
     */
    private function getUpdatedProcessDate(): ?string
    {
        if ($this->mode !== 'E' && ($this->type === 'COT' || $this->type === 'NCT')) {
            return now();
        }

        return $this->processDate ?? null;
    }
}