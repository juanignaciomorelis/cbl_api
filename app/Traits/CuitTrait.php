<?php

namespace App\Traits;

trait CuitTrait
{
    public function cuitValidation(string $cuit)
    {
        if (is_null($cuit)) {
            return false;
        }

        $cuit = str_replace('-', '', $cuit);

        if (strlen($cuit) != 11) {
            return false;
        } else {
            $calculate = (int)$this->CalculateDigitCuil($cuit);
            $digit = (int)substr($cuit, 10);

            return ($calculate === $digit) ? true : false;
        }
    }
    
    private function CalculateDigitCuil(string $cuil): int
    {
        $mult = [5, 4, 3, 2, 7, 6, 5, 4, 3, 2];
        $nums = str_split($cuil);
        $total = 0;

        for ($i = 0; $i < count($mult); $i++) {
            $total += intval($nums[$i]) * $mult[$i];
        }

        $resto = $total % 11;

        if ($resto === 0) {
            return 0;
        } elseif ($resto === 1) {
            return 9;
        } else {
            return 11 - $resto;
        }
    }

    /**
     * Validates Chilean RUT following the exact JavaScript logic
     */
    public function chileRutValidation(string $rut)
    {
        if (is_null($rut)) {
            return false;
        }

        // Pad with zeros if length is not 9
        if (strlen($rut) != 9) {
            $rut = str_pad($rut, 9, '0', STR_PAD_LEFT);
        }

        // Extract verification digit and RUT number
        $digv = strtoupper(substr($rut, 8, 1));
        $rutNumber = substr($rut, 0, 8);

        // Calculate verification digit using Chile_dv logic
        $calculatedDigv = $this->chileDv(intval($rutNumber));

        return $calculatedDigv === $digv;
    }

    /**
     * Calculate Chilean RUT verification digit following Chile_dv logic
     */
    private function chileDv(int $rut): string
    {
        $m = 0;
        $s = 1;
        
        while ($rut > 0) {
            $s = ($s + ($rut % 10) * (9 - $m % 6)) % 11;
            $rut = intval($rut / 10);
            $m++;
        }
        
        return $s ? (string)($s - 1) : 'K';
    }

    /**
     * Validates Uruguayan CI following the exact JavaScript logic
     */
    public function uruguayCiValidation(string $ci)
    {
        if (is_null($ci)) {
            return false;
        }

        // Clean CI (remove non-numeric characters)
        $rut = $this->uruguayCleanCi($ci);
        
        // Extract validator digit
        $validador = substr($rut, 11, 1);
        
        // Pad to 12 characters and remove first character
        $lpad = 12 - strlen($rut);
        $rut = str_repeat('0', $lpad) . $rut;
        $rut = substr($rut, 1, 11);
        $rut = str_split($rut);
        
        // Calculate sum using bases
        $suma = 0;
        $bases = [4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        
        for ($b = 0; $b <= 10; $b++) {
            $suma += intval($rut[$b]) * $bases[$b];
        }
        
        // Calculate validator digit
        $digitivalidador = 11 - ($suma % 11);
        
        if ($digitivalidador == 11 || $digitivalidador == 10) {
            if ($digitivalidador == 11) {
                $digitivalidador = 0;
            } else {
                $digitivalidador = -1;
            }
        }
        
        return $validador == $digitivalidador;
    }

    /**
     * Clean Uruguayan CI (remove non-numeric characters)
     */
    private function uruguayCleanCi(string $ci): string
    {
        return preg_replace('/\D/', '', $ci);
    }
}