<?php
namespace App\Http\Helper;

class DataBaseHelper
{
    public static function productSearchEscape(string $search) : string
    {
        $search = str_replace ('[','[[]',$search);
        $search = str_replace ('_','[_]',$search);
        $search = str_replace ('%','[%]',$search);

        return $search;
    }
}
