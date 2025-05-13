<?php

namespace App\Traits;

use App\Models\Usuario;
use App\Repositories\Mssql\CurrencyRepository;
use App\Repositories\Mssql\UserRepository;

trait ExchangeRateTrait
{
    /**
     * Retrieves the updated exchange rate for the user
     *
     * @param int|null $id
     * @param int $userId
     * @param float|null $exchangeRate
     * @param int|null $currencyId
     * @param float|null $previousExchangeRate
     * @param bool $isMultiCurrency
     * @return float
     */
    public function getUpdatedExchangeRate(
        ?int $id,
        int $userId,
        ?float $exchangeRate,
        ?int $currencyId,
        ?float $previousExchangeRate,
        bool $isMultiCurrency = false
    ): float {
        $defaultExchangeRate = 1;

        if (!$isMultiCurrency) {
            return $defaultExchangeRate;
        }

        if (empty($currencyId)) {
            return $defaultExchangeRate;
        }

        if (resolve(CurrencyRepository::class)->isActiveCurrency($userId, $currencyId)) {
            return $exchangeRate;
        }

        if (empty($id)) {
            return $defaultExchangeRate;
        }

        return $previousExchangeRate ?? $defaultExchangeRate;
    }
}
