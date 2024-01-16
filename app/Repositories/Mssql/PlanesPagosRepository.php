<?php

namespace App\Repositories\Mssql;

use App\Models\PlanesPagos;
use App\Models\UsuarioView;
use App\Models\Usuario;
use App\Models\Planes;

use function MongoDB\select_server;

class PlanesPagosRepository
{   
    private int $user_id;
    private string $country;

    public function __construct(int $user_id, $country)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function create(int $idPlan, string $paymentType, $idPromotionCode, $dateEndPlan = null) : PlanesPagos
    {
        $now = date('Y-m-d 00:00:00');

        return PlanesPagos::on($this->country)->create([
            'IDUsuario'         => $this->user_id,
            'IDPlan'            => $idPlan,
            'FechaDeAlta'       => $now,
            'FechaDePago'       => $now,
            'ImportePagado'     => 0,
            'FormaDePago'       => $paymentType,
            'PagoAnual'         => false,
            'Foto'              => "",
            'NroReferencia'     => "",
            'FechaInicioPlan'   => $now,
            'FechaFinPlan'      => $dateEndPlan ? $dateEndPlan : date('Y-m-d', strtotime(date('Y-m-d H:i:s') . ' + 10 days')), //consultar si es esta cantidad de dias
            'Estado'            => "Aceptado",
            'IDCodigoPromocion' => $idPromotionCode,
            'UpgradePlan'       => "",
        ]);
        
    }

    public function getActivePlan() {
        $plan = new PlanesPagos();

        $user = UsuarioView::on($this->country)->where('IDUsuario', $this->user_id)->first();
        $company = Usuario::on($this->country)->where([
            ['IDUsuarioPadre', '!=', null],
            ['IDUsuario', '=', $this->user_id]
        ])->first();

        $dateFrom = date('Y/m/d');
        $dateFrom = date('Y/m/d', strtotime($dateFrom. ' + 1 days'));     
        
        if ($user != null && $user->IDUsuarioAdicional > 0 && empty($user->IDUsuarioPadre)) {
            $plan = PlanesPagos::on($this->country)->with('plan')->where([
                ['IDUsuario', '=', $this->user_id],
                ['FechaInicioPlan', '<=', $dateFrom],
                ['FechaFinPlan', '>=', date('Y/m/d')],
                ['Estado', '=', 'Aceptado']
            ])->first();
        }
        else if ($company != null) {
            $plan = PlanesPagos::on($this->country)->with('plan')->where([
                ['IDUsuario', '=', $company->IDUsuarioPadre],
                ['FechaInicioPlan', '<=', $dateFrom],
                ['FechaFinPlan', '>=', date('Y/m/d')],
                ['Estado', '=', 'Aceptado']
            ])->first();
        }
        else {
           $plan = PlanesPagos::on($this->country)->with('plan')->where([
                ['IDUsuario', '=', $this->user_id],
                ['FechaInicioPlan', '<=', $dateFrom],
                ['FechaFinPlan', '>=', date('Y/m/d')],
                ['Estado', '=', 'Aceptado']
            ])->first();
        }
        

        if ($user != null && $user->TieneDebitoAutomatico && $plan == null) {
            if (is_null($user->IDUsuarioPadre)) {
                $plan = PlanesPagos::on($this->country)->with('plan')
                    ->where([
                        ['IDUsuario', '=', $this->user_id],
                        ['Estado', '=', 'Aceptado'],
                        ['FechaInicioPlan', '<=', $dateFrom],
                        ['FechaFinPlan', '>=', date('Y/m/d')]
                    ])
                    ->orWhere([
                        ['IDUsuario', '=', $this->user_id],
                        ['Estado', '=', 'Pendiente'],
                        ['FechaInicioPlan', '<=', $dateFrom],
                        ['FechaFinPlan', '>=', date('Y/m/d')]
                    ])
                    ->orderBy('FechaDeAlta','DESC')->first();

            }
            else {

                $plan = PlanesPagos::on($this->country)->with('plan')
                    ->where([
                        ['IDUsuario', '=', $user->IDUsuarioPadre],
                        ['Estado', '=', 'Aceptado'],
                        ['FechaInicioPlan', '<=', $dateFrom],
                        ['FechaFinPlan', '>=', date('Y/m/d')]
                    ])
                    ->orWhere([
                        ['IDUsuario', '=', $user->IDUsuarioPadre],
                        ['Estado', '=', 'Pendiente'],
                        ['FechaInicioPlan', '<=', $dateFrom],
                        ['FechaFinPlan', '>=', date('Y/m/d')]
                    ])
                    ->orderBy('FechaDeAlta','DESC')->first();
            }
        }

        return $plan;
    }


    public function getCurrentPlan( int $userId)
    {
        return PlanesPagos::on($this->country)->with('plan')->where([['IDUsuario', $userId],['Estado', 'Aceptado']])->orderBy('FechaFinPlan','DESC')->first();
    }

    public function getFirstPayment(int $userId)
    {
        return PlanesPagos::on($this->country)
            ->with('plan')
            ->where([
                ['IDUsuario', $userId],
                ['IDPlan', '<>', 6]
            ])
            ->first();
    }

    public function getLastPayment(int $userId)
    {
        return PlanesPagos::on($this->country)
            ->with('plan')
            ->where([
                ['IDUsuario', $userId],
                ['IDPlan', '<>', 6]
            ])
            ->orderBy('IDPlanesPagos','DESC')
            ->first();
    }
}