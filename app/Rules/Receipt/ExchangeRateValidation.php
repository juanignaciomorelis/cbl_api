<?php

namespace App\Rules\Receipt;

use Illuminate\Contracts\Validation\Rule;

class ExchangeRateValidation implements Rule
{

    /**
     * Porcentaje mínimo del valor de ARCA permitido (2%)
     */
    private const MIN_RATE_PERCENTAGE = 2;

    /**
     * Porcentaje máximo del valor de ARCA permitido (400%)
     */
    private const MAX_RATE_PERCENTAGE = 400;

    /**
     * Constructor for initializing the class with the given ARCA rate.
     *
     * @param float $arcaRate The ARCA rate to be assigned.
     */
    public function __construct(private readonly float $arcaRate)
    {
    }

    /**
     * Validates whether the given value is within the acceptable range
     * defined by a percentage of the ARCA rate.
     *
     * @param string $attribute The name of the attribute being validated.
     * @param mixed $value The value of the attribute to validate.
     * @return bool                Returns true if the value is valid, false otherwise.
     */
    public function passes($attribute, $value): bool
    {
        $lowerBound = $this->calculateLowerBound();
        $upperBound = $this->calculateUpperBound();

        return $this->isWithinAllowedRange($value, $lowerBound, $upperBound);
    }

    /**
     * Returns an error message related to CAE retrieval and exchange rate constraints.
     *
     * @return string The error message indicating potential issues with loaded data
     *                and the exchange rate limits as provided by ARCA's guidelines.
     */
    public function message(): string
    {
        return 'No se pudo obtener el CAE, revise los datos cargados. El tipo de cambio no podra ser inferior al 2% ni superior en un 400% del que suministra ARCA como orientativo de acuerdo a la cotizacion oficial. Ver Metodo FEParamGetCotizacion';
    }

    /**
     * Retrieves the error code for an invalid exchange rate.
     *
     * @return string The error code indicating the validation error.
     */
    public function getErrorCode(): string
    {
        return 'EXCHANGE_RATE_VALIDATION_ERROR';
    }

    /**
     * Verifica si el valor está dentro del rango permitido.
     *
     * @param mixed $value El valor a validar
     * @param float $lowerBound El límite inferior del rango
     * @param float $upperBound El límite superior del rango
     * @return bool
     */
    private function isWithinAllowedRange($value, float $lowerBound, float $upperBound): bool
    {
        return $value >= $lowerBound && $value <= $upperBound;
    }

    /**
     * Calcula el límite inferior del rango permitido.
     *
     * @return float
     */
    private function calculateLowerBound(): float
    {
        return $this->arcaRate - $this->getMinimumAllowedRate();
    }

    /**
     * Calcula el límite superior del rango permitido.
     *
     * @return float
     */
    private function calculateUpperBound(): float
    {
        return $this->getMaximumAllowedRate() - $this->arcaRate;

    }

    /**
     * Calcula el valor mínimo permitido basado en el porcentaje definido.
     *
     * @return float
     */
    private function getMinimumAllowedRate(): float
    {
        return $this->arcaRate * (self::MIN_RATE_PERCENTAGE / 100);
    }

    /**
     * Calcula el valor máximo permitido basado en el porcentaje definido.
     *
     * @return float
     */
    private function getMaximumAllowedRate(): float
    {
        return $this->arcaRate * (self::MAX_RATE_PERCENTAGE / 100);
    }
}
