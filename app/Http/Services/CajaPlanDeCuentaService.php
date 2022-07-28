<?php

namespace App\Http\Services;

use App\Models\Cajas;
use App\Repositories\Mssql\PlanDeCuentaRepository;
use App\Models\PlanDeCuenta;
use App\Repositories\Mssql\CajaPlanDeCuentaRepository;
use Illuminate\Support\Facades\DB;

class CajaPlanDeCuentaService
{

    public function createDefaultCorporativo(Cajas $caja)
    {
        $caja_plan_cuenta = $caja->cajaplandecuenta;
        $user = $caja->usuario;

        $country_db = config('countries.name_reverse')[$user->Pais];

        if(!$caja_plan_cuenta)
        {
            $configuracion_plan = $user->configuracionplandecuentas;

            if($configuracion_plan)
            {
                $plan_padre = PlanDeCuenta::on($country_db)->where('IDPlanDeCuenta', $configuracion_plan->IDCtaBancos)->first();

                if($plan_padre)
                {
                    $max_codigo = DB::connection($country_db)->select('EXEC ObtenerMaxCodigoPCxIDPadre ' . $user->IDUsuario . ', ' . $plan_padre->IDPlanDeCuenta);
                    
                    if($max_codigo[0]->Puntos)
                    {
                        $codigo = $plan_padre->Codigo . '.' . $max_codigo[0]->Numero + 1;
                    } else {
                        $codigo = $max_codigo[0]->Numero + 1;
                    }
                    
                    $plan_cuenta = PlanDeCuenta::on($country_db)->where('IDUsuario', $user->IDUsuario)->where('Nombre', $caja->Nombre)->first();
                    
                    if(!$plan_cuenta)
                    {
                        $plan_cuenta_repository = new PlanDeCuentaRepository($user->IDUsuario, $country_db);
                        $plan_cuenta = $plan_cuenta_repository->create([
                            'Codigo'    => $codigo,
                            'Nombre'    => $caja->Nombre,
                            'IDUsuario' => $user->IDUsuario,
                            'AdminiteAsientoManual' => 0,
                            'TipoDeCuenta' => 'ACTIVO'
                        ]);
                    }

                    $caja_plan_cuenta = new CajaPlanDeCuentaRepository($user->IDUsuario, $country_db);
                    $caja_plan_cuenta->create($caja->IDCaja, $plan_cuenta->IDPlanDeCuenta);

                }
            }
        }
    }
}
