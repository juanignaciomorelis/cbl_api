<?php

namespace App\Domain\DTO\Ar\Invoice;

class PriceCalculator
{
    /**
     * Calcula el precio después de aplicar un descuento porcentual.
     *
     * @param float $price Precio original
     * @param float $discount Descuento en porcentaje
     * @return float Precio con descuento aplicado
     */
    public function calculatePriceWithDiscount(float $price, float $discount): float
    {
        return ($discount > 0) ? $price - ($price * $discount / 100) : $price;
    }

    /**
     * Calcula el precio después de aplicar el IVA.
     *
     * @param float $price Precio original
     * @param float|null $vat Porcentaje de IVA
     * @return float Precio con IVA incluido
     */
    public function calculatePriceWithVat(float $price, ?float $vat): float
    {
        if ($vat === null) {
            return $price;
        }

        return ($vat > 0) ? $price + ($price * $vat / 100) : $price;
    }

    /**
     * Calcula el costo interno basado en el tipo de moneda y tasa de cambio.
     *
     * @param int $currencyId ID de la moneda actual
     * @param int $currencyItemId ID de la moneda del ítem
     * @param int $defaultCurrencyId ID de la moneda predeterminada
     * @param float $ppp Precio unitario
     * @param float $exchangeRate Tasa de cambio
     * @return float|null Costo interno calculado o null si no se necesita conversión
     */
    public function calculateInternalCost(
        int   $currencyId,
        int   $currencyItemId,
        int   $defaultCurrencyId,
        float $ppp,
        float $exchangeRate
    ): ?float
    {
        if ($currencyId == $currencyItemId) {
            return null;
        }

        if ($currencyId == $defaultCurrencyId) {
            return $ppp * $exchangeRate;
        }

        return $ppp / $exchangeRate;
    }

    /**
     * Calcula el precio sin aplicar tasa de cambio.
     *
     * @param int $currencyId ID de la moneda actual
     * @param int $currencyItemId ID de la moneda del ítem
     * @param int $defaultCurrencyId ID de la moneda predeterminada
     * @param float $unitPrice Precio unitario
     * @param float $exchangeRate Tasa de cambio
     * @return float Precio calculado
     */
    public function calculatePriceWithoutExchangeRate(
        int   $currencyId,
        int   $currencyItemId,
        int   $defaultCurrencyId,
        float $unitPrice,
        float $exchangeRate
    ): float
    {
        if ($currencyId === $currencyItemId) {
            return $unitPrice;
        }

        if ($exchangeRate <= 0) {
            throw new \InvalidArgumentException('El tipo de cambio debe ser mayor que cero');
        }

        if ($currencyId === $defaultCurrencyId) {
            return $unitPrice / $exchangeRate;
        }

        return $unitPrice * $exchangeRate;
    }

}
