<?php
namespace App\Http\Helper;

class DataBaseHelper
{
    public static function productSearchEscape(string $search) : string
    {
        $search = preg_replace('/\[(.*?)\]/', '[[\1]]', $search);

        return str_replace(['%','_'],['[%]','[_]'], $search);
    }
}
