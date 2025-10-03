<?php

namespace App\Repositories\Mssql;

use App\Models\Currency;
use App\Models\UserChangeTypes;
use Illuminate\Support\Carbon;

class CurrencyRepository extends Currency{

    public function __construct()
    {
        parent::__construct();
    }

    public function getCurrencies()
    {
        $currencies = Currency::join('MonedasBase', 'Monedas.IDMonedaBase', '=', 'MonedasBase.IDMonedaBase')
                ->orderBy('CodigoMoneda', 'desc')
                ->get();

        return $currencies;
    }

    public function lastChangeType($idMoneda) {
        $changeType = UserChangeTypes::where('IDMoneda', $idMoneda)
                ->orderBy('IDTipoDeCambioUsuario', 'desc')
                ->first();

        $changeTypeResult = (is_null($changeType)) ? 0:$changeType->Valor;

        return $changeTypeResult;
    }

    public function getCurrency($id){
        return Currency::find($id);
    }

    public function getCurrencyByCode(string $code) {
        return Currency::join('MonedasBase', 'Monedas.IDMonedaBase', '=', 'MonedasBase.IDMonedaBase')
                ->where('MonedasBase.CodigoISO', $code)
                ->first();
    }

    /**
     * Checks if the currency is active for the given user.
     *
     * @     * @param int $userId The ID of the user.
     * @param int $currencyId The ID of the currency.
     * @return bool Returns true if the currency is active for the user, false otherwise.
     */
    public function isActiveCurrency(int $userId, int $currencyId): bool
    {
        return Currency::where('IDMoneda', $currencyId)
            ->where('IDUsuario', $userId)Id)
            ->where('IDMoneda', $currencyId)
        ->where('Activa', true)
        ->exists();
    }

    /**
     * Checks the last exchange rate for a user and currency and creates a new record if necessary.
     *
     * @param int $userId The ID of the user.
     * @param int $currencyId The ID of the currency.
     * @param float $exchangeRate The exchange rate to check.
     * @return float
     */
    public function updateLastExchangeRateIfDifferent(int $userId, int $currencyId, float $exchangeRate): float
    {
        $lastExchangeRate = $this->lastChangeType($currencyId);

        if ($this->shouldUpdateExchangeRate($lastExchangeRate, $exchangeRate)) {
            UserChangeTypes::create([
                'IDUsuario' => $userId,
                'IDMoneda' => $currencyId,
                'Valor' => $exchangeRate,
                'Fecha' => now(),
            ]);
        }

        return $exchangeRate;
    }

    /**
     * Gets the ID of the secondary currency for a user.
     *
     * @return int The ID of the secondary currency or 0 if it does not exist.
     */
    public static function getSecondaryCurrencyId(): int
    {
        // Search for the secondary currency in the database
        $secondaryCurrency = Currency::where('PorDefecto', false)
            ->first();

        // Return the ID of the secondary currency or 0 if it does not exist
        return $secondaryCurrency ? $secondaryCurrency->IDMoneda : 0;
    }


    private function shouldUpdateExchangeRate(?float $lastExchangeRate, float $newExchangeRate): bool
    {
        return !$lastExchangeRate || $lastExchangeRate != $newExchangeRate;
    }

    public function createCurrencyByUserId($userId, $currencyBaseId)
    {
        $currency = Currency::create([
            'IDUsuario' => $userId,
            'IDMonedaBase' => $currencyBaseId,
            'PorDefecto' => true,
            'Activa' => true,
            'FechaAlta' => Carbon::now()
        ]);

        return $currency;
    }
}
