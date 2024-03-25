<?php

namespace App\Traits;


trait DocumentNumberTrait
{

    public function validateDocumentNumber($value, $country): bool
    {
        $isValid = false;
        switch ($country) {
            case 'ar':
                $isValid = $this->validateCuitAR($value);
                break;
            case 'cl':
                $isValid = $this->validateDocumentCL($value);
                break;
            case 'uy':
                $isValid = $this->validateDocumentUY($value);
                break;
        }

        return $isValid;
    }

    public function validateCuitAR($value): bool
    {
        $cuit = str_replace("-", "", $value);

        if (strlen($cuit) != 11 || !is_numeric($cuit)) {
            return false;
        }

        $sum = 0;
        $multipliers = [5, 4, 3, 2, 7, 6, 5, 4, 3, 2];
        for ($i = 0; $i < 10; $i++) {
            $sum += $cuit[$i] * $multipliers[$i];
        }

        $remainder = $sum % 11;
        $checkDigit = ($remainder == 0) ? 0 : 11 - $remainder;

        return $cuit[10] == $checkDigit;
    }

    public function validateDocumentCL($value): bool
    {
        $nroFiscal = str_replace("-", "", $value);

        if (strlen($nroFiscal) < 9) {
            $nroFiscal = str_pad($nroFiscal, 9, '0', STR_PAD_LEFT);
        }

        $digv = strtoupper(substr($nroFiscal, -1));
        $preRut = substr($nroFiscal, 0, 8);

        if ($digv !== self::digitoChile((int)$preRut)) {
            return false;
        }
        return true;
    }

    public function validateDocumentUY($value): bool
    {
        $nroFiscal = str_replace("-", "", $value);

        $validador = substr($nroFiscal, 11, 1);
        $lpad = 12 - strlen($nroFiscal);
        $nroFiscal = str_repeat('0', $lpad) . $nroFiscal;

        $nroFiscal = substr($nroFiscal, 1, 11);
        $nroFiscalSplit = str_split($nroFiscal);
        array_shift($nroFiscalSplit);
        array_pop($nroFiscalSplit);

        $suma = 0;
        $bases = array(4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2);

        for ($b = 0; $b <= 10; $b++) {
            $suma += (int)$nroFiscalSplit[$b] * $bases[$b];
        }

        $digitivalidador = 11 - ($suma % 11);

        if ($digitivalidador == 11 || $digitivalidador == 10) {
            $digitivalidador = ($digitivalidador == 11) ? 0 : -1;
        }

        if ($validador !== (string)$digitivalidador) {
            return false;
        } else {
            return true;
        }
    }

    private static function digitoChile($rut): string
    {
        $suma = 0;
        $multiplicador = 1;

        while ($rut != 0) {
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
        } else if ($suma == 10) {
            return "K";
        } else {
            return (string)$suma;
        }
    }
}
