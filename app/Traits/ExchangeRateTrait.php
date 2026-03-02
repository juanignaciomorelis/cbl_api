<?php

namespace App\Traits;

use App\Repositories\Mssql\CurrencyRepository;

trait ExchangeRateTrait
{
    /**
     * Retrieves the updated exchange rate for the user
     *
     * @param int|null $id
     * @param float|null $exchangeRate
     * @param int|null $currencyId
     * @param float|null $previousExchangeRate
     * @param bool $isMultiCurrency
     * @return ?float
     */
    public function getUpdatedExchangeRate(
        ?int $id,
        ?float $exchangeRate,
        ?int $currencyId,
        ?float $previousExchangeRate,
        bool $isMultiCurrency = false
    ): ?float {
        $defaultExchangeRate = 1;

        if (!$isMultiCurrency) {
            return $defaultExchangeRate;
        }

        if (empty($currencyId)) {
            return $defaultExchangeRate;
        }

        if (resolve(CurrencyRepository::class)->isActiveCurrency($currencyId)) {
            return $exchangeRate;
        }

        if (empty($id)) {
            return $defaultExchangeRate;
        }

        return $previousExchangeRate ?? $defaultExchangeRate;
    }
}
