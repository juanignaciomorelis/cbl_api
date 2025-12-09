<?php

namespace App\Traits;


trait DocumentNumberTrait
{
    public function validateDocumentNumber(string $value, string $country): bool
    {
        $isValid = false;
        switch (strtolower($country)) {
            case 'ar':
                $isValid = $this->validateCuitAR($value);
                break;
            case 'cl':
                $isValid = $this->validateDocumentCL($value);
                break;
            case 'uy':
                $isValid = $this->validateDocumentUY($value);
                break;
            case 'py':
                $isValid = $this->validateDocumentPY($value);
                break;
        }

        return $isValid;
    }

    public function validateCuitAR(string $value): bool
    {
        $cuit = str_replace("-", "", $value);

        if (strlen($cuit) !== 11 || !is_numeric($cuit)) {
            return false;
        }

        $sum = 0;
        $multipliers = [5, 4, 3, 2, 7, 6, 5, 4, 3, 2];
        for ($i = 0; $i < 10; $i++) {
            $sum += (int)$cuit[$i] * $multipliers[$i];
        }

        $remainder = $sum % 11;
        $checkDigit = ($remainder == 0) ? 0 : 11 - $remainder;

        return (int)$cuit[10] === $checkDigit;
    }

    public function validateDocumentCL(string $value): bool
    {
        $nroFiscal = str_replace("-", "", $value);

        if (strlen($nroFiscal) < 9) {
            $nroFiscal = str_pad($nroFiscal, 9, '0', STR_PAD_LEFT);
        }

        $digv = strtoupper(substr($nroFiscal, -1));
        $preRut = substr($nroFiscal, 0, 8);

        return $digv === self::digitoChile((int)$preRut);
    }

    public function validateDocumentUY(string $value): bool
    {
        $nroFiscal = str_replace("-", "", $value);

        $validador = substr($nroFiscal, -1);
        $nroFiscal = str_pad($nroFiscal, 12, '0', STR_PAD_LEFT);
        $nroFiscalSplit = array_map('intval', str_split($nroFiscal));

        array_pop($nroFiscalSplit);  // Eliminar el último dígito

        $suma = 0;
        $bases = [4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

        for ($b = 0; $b < count($bases); $b++) {
            $suma += $nroFiscalSplit[$b] * $bases[$b];
        }

        $digitivalidador = 11 - ($suma % 11);

        if ($digitivalidador === 11 || $digitivalidador === 10) {
            $digitivalidador = ($digitivalidador === 11) ? 0 : -1;
        }

        return (string)$digitivalidador === $validador;
    }

    /**
     * Validar RUC paraguayo
     * RUC paraguayo: 8 dígitos base + 1 dígito verificador opcional (total 8-9 dígitos)
     *
     * @param string|null $value
     * @return bool
     */
    public function validateDocumentPY(?string $value): bool
    {
        if ($value === null) {
            return true;
        }

        // Limpiar caracteres no numéricos
        $clean = preg_replace('/\D/', '', $value);

        // Si está vacío después de limpiar, es válido
        if (strlen($clean) === 0) {
            return true;
        }

        // RUC paraguayo: 8 dígitos base + 1 dígito verificador opcional (total 8-9 dígitos)
        if (strlen($clean) < 8 || strlen($clean) > 9) {
            return false;
        }

        // Solo números
        return ctype_digit($clean);
    }

    private static function digitoChile(int $rut): string
    {
        $suma = 0;
        $multiplicador = 1;

        while ($rut !== 0) {
            $multiplicador++;
            if ($multiplicador == 8) {
                $multiplicador = 2;
            }
            $suma += ($rut % 10) * $multiplicador;
            $rut = (int)($rut / 10);
        }

        $suma = 11 - ($suma % 11);

        if ($suma == 11) {
            return "0";
        } elseif ($suma == 10) {
            return "K";
        } else {
            return (string)$suma;
        }
    }
}
