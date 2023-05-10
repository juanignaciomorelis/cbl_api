<?php
namespace App\Traits;

trait PlanTrait{

    private function plansType($plan = null) {
        $arr = [
            "purchase" => "CtasFiltroCompras",
            "sale" => "CtasFiltroVentas",
            "merchandise" => "IDCtaMercaderia",
        ];

        if($plan)
            return $arr[$plan];
        return $arr;
    }
}