<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;

class NumericPrecision implements Rule
{
    protected $precision;
    protected $scale;

    public function __construct($precision = 38, $scale = 10)
    {
        $this->precision = $precision;
        $this->scale = $scale;
    }

    public function passes($attribute, $value)
    {
        // Validar que sea numérico primero
        if (!is_numeric($value)) {
            return false;
        }

        // Convertir a string sin notación científica
        $valueStr = $this->normalizeNumber($value);

        // Remover signo negativo si existe
        $valueStr = ltrim($valueStr, '-');

        // Separar parte entera y decimal
        if (strpos($valueStr, '.') !== false) {
            list($integerPart, $decimalPart) = explode('.', $valueStr);
        } else {
            $integerPart = $valueStr;
            $decimalPart = '';
        }

        // Calcular dígitos máximos para la parte entera
        $maxIntegerDigits = $this->precision - $this->scale;

        // Validar que la parte entera no exceda el límite
        if (strlen($integerPart) > $maxIntegerDigits) {
            return false;
        }

        return true;
    }

    protected function normalizeNumber($value)
    {
        if (is_string($value)) {
            return $value;
        }

        return number_format($value, 10, '.', '');
    }

    public function message()
    {
        return 'El :attribute excede el valor máximo permitido.';
    }
}
