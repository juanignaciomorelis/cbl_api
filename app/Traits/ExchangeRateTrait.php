<?php

namespace App\Traits;

use App\Repositories\Mssql\CurrencyRepository;

trait ExchangeRateTrait
{
    /**
     * Retrieves the updated exchange rate for the user
     *
     * @param int|null $id
     * @param int|null $userId
     * @param float|null $exchangeRate
     * @param int|null $currencyId
     * @param float|null $previousExchangeRate
     * @return float
     */
    public function getUpdatedExchangeRate(
        ?int $id,
        ?int $userId,
        ?float $exchangeRate,
        ?int $currencyId,
        ?float $previousExchangeRate
    ): float {
        $defaultExchangeRate = 1;

        if (empty($currencyId)) {
            return $defaultExchangeRate;
        }

        if (!empty($userId) && resolve(CurrencyRepository::class)->isActiveCurrency($userId, $currencyId)) {
            return $exchangeRate;
        }

        if (empty($id)) {
            return $defaultExchangeRate;
        }

        return $previousExchangeRate ?? $defaultExchangeRate;
    }
}