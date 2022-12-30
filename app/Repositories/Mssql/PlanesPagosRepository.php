<?php

namespace App\Repositories\Mssql;

use App\Models\PlanesPagos;
use App\Models\UsuarioView;
use App\Models\Usuario;
use App\Models\Planes;

class PlanesPagosRepository
{   
    private int $user_id;
    private string $country;

    public function __construct(int $user_id, $country)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function createInitial() : PlanesPagos
    {
        $now = date('Y-m-d H:i:s');

        return PlanesPagos::on($this->country)->create([
            'IDUsuario'         => $this->user_id,
            'IDPlan'            => 6,
            'FechaDeAlta'       => $now,
            'FechaDePago'       => $now,
            'ImportePagado'     => 0,
            'FormaDePago'       => "-",
            'PagoAnual'         => false,
            'Foto'              => "",
            'NroReferencia'     => "",
            'FechaInicioPlan'   => $now,
            'FechaFinPlan'      => date('Y-m-d', strtotime(date('Y-m-d H:i:s') . ' + 10 days')), //consultar si es esta cantidad de dias
            'Estado'            => "Aceptado",
            'IDCodigoPromocion' => "",
            'UpgradePlan'       => "",
        ]);
        
    }

    public function getCurrentPlan() {
        $plan = new PlanesPagos();

        $user = UsuarioView::on($this->country)->where('IDUsuario', $this->user_id)->first();
        $company = Usuario::on($this->country)->where([
            ['IDUsuarioPadre', '!=', null],
            ['IDUsuario', '=', $this->user_id]
        ])->first();

        $dateFrom = date('Y/m/d');
        $dateFrom = date('Y/m/d', strtotime($dateFrom. ' + 1 days'));     
        
        if ($user != null && $user->IDUsuarioAdicional > 0 && empty($user->IDUsuarioPadre)) {
            var_dump('Entra aca @1');
            $plan = PlanesPagos::on($this->country)->with('plan')->where([
                ['IDUsuario', '=', $this->user_id],
                ['FechaInicioPlan', '<=', $dateFrom],
                ['FechaFinPlan', '>=', date('Y/m/d')],
                ['Estado', '=', 'Aceptado']
            ])->first();
        }
        else if ($company != null) {
            var_dump('Entra aca @2');
            $plan = PlanesPagos::on($this->country)->with('plan')->where([
                ['IDUsuario', '=', $company->IDUsuarioPadre],
                ['FechaInicioPlan', '<=', $dateFrom],
                ['FechaFinPlan', '>=', date('Y/m/d')],
                ['Estado', '=', 'Aceptado']
            ])->first();
        }
        else {
            var_dump('Entra aca @3');
            $plan = PlanesPagos::on($this->country)->with('plan')->where([
                ['IDUsuario', '=', $this->user_id],
                ['FechaInicioPlan', '<=', $dateFrom],
                ['FechaFinPlan', '>=', date('Y/m/d')],
                ['Estado', '=', 'Aceptado']
            ])->first();
        }
        

        if ($user != null && $user->TieneDebitoAutomatico && $plan == null) {
            if (is_null($user->IDUsuarioPadre)) {
                var_dump('Entra aca @4');
                $plan = PlanesPagos::on($this->country)->with('plan')
                    ->where([
                        ['IDUsuario', '=', $this->user_id],
                        ['Estado', '=', 'Aceptado']
                    ])
                    ->orWhere([
                        ['IDUsuario', '=', $this->user_id],
                        ['Estado', '=', 'Pendiente']
                    ])
                    ->orderBy('FechaDeAlta','DESC')->first();

            }
            else {
                var_dump('Entra aca @5');
                $plan = PlanesPagos::on($this->country)->with('plan')
                    ->where([
                        ['IDUsuario', '=', $user->IDUsuarioPadre],
                        ['Estado', '=', 'Aceptado']
                    ])
                    ->orWhere([
                        ['IDUsuario', '=', $user->IDUsuarioPadre],
                        ['Estado', '=', 'Pendiente']
                    ])
                    ->orderBy('FechaDeAlta','DESC')->first();
            }
        }

        if(!$plan) {
            var_dump('Entra aca @6');
            $objetoPlan = Planes::on($this->country)->where('IDPlan', 1)->first();
            $plan = new \stdClass;
            $plan->plan = $objetoPlan;
        }

    
        exit;

        return $plan;
    }

}