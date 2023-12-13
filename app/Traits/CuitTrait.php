<?php 
namespace App\Traits;


trait CuitTrait{

    public function validateCuit($value){
        $cuit = str_replace("-", "", $value);

        if(strlen($cuit) != 11 || !is_numeric($cuit)){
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
}
