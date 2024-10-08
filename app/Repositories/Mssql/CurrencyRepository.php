<?php

namespace App\Repositories\Mssql;

use App\Models\Currency;
use App\Models\UserChangeTypes;

class CurrencyRepository extends Currency{
    
    public function __construct(){parent::__construct();}    
    
    public function getCurrencies(){        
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
     * @param int $userId The ID of the user.
     * @param int $currencyId The ID of the currency.
     * @return bool Returns true if the currency is active, false otherwise.
     */
    public function isActiveCurrency(int $userId, int $currencyId): bool
    {
        $currency = Currency::where('IDUsuario', $userId)
            ->where('IDMoneda', $currencyId)
            ->firstOrFail();

        return $currency->Activa === 'true';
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

    private function shouldUpdateExchangeRate(?float $lastExchangeRate, float $newExchangeRate): bool
    {
        return !$lastExchangeRate || $lastExchangeRate != $newExchangeRate;
    }
}