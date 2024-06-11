<?php
namespace App\Http\Helper;

class BulkImportHelper
{
    public function booleanTraslate($value) : int {
        if (is_bool($value)) return $value;
        $value = mb_strtoupper($value, 'UTF-8');
        return $value == 'SI' ? 1 : 0;
    }


    public function separateNumber(float $number) : array {
        $explode = explode('.',  $number);

        return [
            'int' => intval($explode[0]),
            'decimals' => isset($explode[1]) ? intval($explode[1]) : 0,
        ];
    }
}
