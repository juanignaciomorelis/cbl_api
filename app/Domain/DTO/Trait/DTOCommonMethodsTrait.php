<?php

namespace App\Domain\DTO\Trait;

use App\Models\CondicionesVenta;
use App\Repositories\Mssql\CondicionesVentaRepository;
use App\Repositories\Mssql\CurrencyRepository;
use App\Repositories\Mssql\InventariosRepository;
use App\Repositories\Mssql\ReceiptRepository;
use App\Repositories\Mssql\UsuarioAdicionalRepository;
use App\Utilities\DateParser;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Validator;

trait DTOCommonMethodsTrait
{
    /**
     * @param int|null $salesConditionId
     * @param string|null $salesConditionName
     * @return CondicionesVenta|null
     * @throws \Throwable
     */
    private function getSalesCondition(int $salesConditionId = null, string $salesConditionName = null): ?CondicionesVenta
    {
        if ($salesConditionId === null && $salesConditionName === null) {
            return null;
        }

        $salesConditionRepository = new CondicionesVentaRepository($this->userId, $this->country);
        $salesConditionModel = $salesConditionRepository->getCondition(
            $salesConditionId,
            $salesConditionName ? Str::ucfirst($salesConditionName) : null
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
     * @param int|null $sellerId
     * @param int|null $additionalUserId
     * @return float|null
     */
    private function getCommission(?int $sellerId, ?int $additionalUserId): ?float
    {
        if ($sellerId === null && $additionalUserId === null) {
            return null;
        }

        $userId = $sellerId ?? $additionalUserId;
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
            return ReceiptRepository::getNextReceiptNumber($this->type, $this->userId, $this->salesPointId);
        }

        return $this->number ?? '0';
    }

    /**
     * Retrieves the updated commission for the user
     *
     * @param string|null $type
     * @param string|null $mode
     * @return string|null
     */
    private function getUpdatedMode(?string $type, ?string $mode): ?string
    {
        return ($type === 'COT' || $type === 'NCT') ? 'O' : ($mode ?? null);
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

        if (empty($this->currencyId)) {
            return 1;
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
     * @param string|null $mode
     * @param string|null $type
     * @param string|null $processDate
     * @return Carbon|null The updated process date or null if not applicable
     */
    private function getUpdatedProcessDate(?string $mode, ?string $type, ?string $processDate): ?Carbon
    {
        if ($mode !== 'E' && ($type === 'COT' || $type === 'NCT')) {
            return now();
        }

        return $processDate ? DateParser::parse($processDate) : null;
    }
}