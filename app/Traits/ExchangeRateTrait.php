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
     * @param Usuario $user
     * @param float|null $exchangeRate
     * @param int|null $currencyId
     * @param float|null $previousExchangeRate
     * @return float
     */
    public function getUpdatedExchangeRate(
        ?int $id,
        Usuario $user,
        ?float $exchangeRate,
        ?int $currencyId,
        ?float $previousExchangeRate
    ): float {
        $defaultExchangeRate = 1;

        if (!$user->isMultiCurrencyUser()) {
            return $defaultExchangeRate;
        }

        if (empty($currencyId)) {
            return $defaultExchangeRate;
        }

        if (resolve(CurrencyRepository::class)->isActiveCurrency($user->IDUsuario, $currencyId)) {
            return $exchangeRate;
        }

        if (empty($id)) {
            return $defaultExchangeRate;
        }

        return $previousExchangeRate ?? $defaultExchangeRate;
    }
}