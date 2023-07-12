<?php
namespace App\Traits;

trait PlanTrait{

    private function plansType($plan = null) {
        $arr = [
            "purchase" => "CtasFiltroCompras",
            "sale" => "CtasFiltroVentas",
            "merchandise" => "IDCtaMercaderia",
            "banks" => "IDCtaBancos"
        ];

        if($plan)
            return $arr[$plan];
        return $arr;
    }
}