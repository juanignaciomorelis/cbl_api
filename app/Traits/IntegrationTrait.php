<?php
namespace App\Traits;

use Illuminate\Support\Str;

Trait IntegrationTrait{

    public function getType($type){
        $types = [
        "mercadolibre" => "ML",
        "tiendanube" => "TN",
        "shopee" => "SP",
        "wordpress" => "WP",
        "prestashop" => "PR",
        ];

        if($types[Str::lower($type)]??null)
            return $types[Str::lower($type)];
        return "GL";
    }
}