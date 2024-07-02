<?php
namespace App\Http\Helper;

class BulkImportHelper
{
    public function booleanTraslate($value) : int {
        $value = mb_strtoupper($value, 'UTF-8');
        return match ($value) {
            'SI' => 1,
            'NO' => 0,
            default => (int)$value
        };
    }


    public function separateNumber(float $number) : array {
        $explode = explode('.',  (string)$number);

        return [
            'int' => (string)$explode[0],
            'decimals' => isset($explode[1]) ? (string)$explode[1] : 0,
        ];
    }

    
    public function sanatizeCurrency(string $currency) : string  {
        return match ($currency) {
            '$' => 'ARS',
            'U$S' => 'USD',
            default => $currency
            };
    }

    
    public function lineBreack(string $str) : string {
        $str = str_replace('\\r', "\r",$str);
        $str = str_replace('\\n', "\n",$str);
        return $str;
    }

}
