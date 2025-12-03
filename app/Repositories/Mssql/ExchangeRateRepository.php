<?php

namespace App\Repositories\Mssql;

use App\Models\ExchangeRate;

/**
 * Class ExchangeRateRepository
 * @package App\Repositories\Mssql
 *
 * This class is responsible for interacting with the exchange rate data in the database.
 * It provides methods to retrieve the latest exchange rates based on the base currency ID.
 */
class ExchangeRateRepository
{
    /**
     * Retrieves the latest exchange rate from the database.
     *
     * @param int|null $baseCurrencyId Optional ID of the base currency to filter the results.
     * @return float|null The latest exchange rate value.
     */
    public function getLatestExchangeRate(?int $baseCurrencyId = null): ?float
    {
        $query = ExchangeRate::query();

        if (!empty($baseCurrencyId)) {
            $query->where('IDMonedaBase', $baseCurrencyId);
        }

        return $query->orderBy('Anio', 'desc')
            ->orderBy('Mes', 'desc')
            ->orderBy('Dia', 'desc')
            ->value('Cotizacion');
    }
}
