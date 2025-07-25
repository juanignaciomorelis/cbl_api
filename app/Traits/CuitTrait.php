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
}