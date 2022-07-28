<?php

namespace App\Http\Services;

use App\Models\Bancos;
use App\Models\PlanDeCuenta;
use App\Repositories\Mssql\BancoPlanDeCuentaRepository;
use App\Repositories\Mssql\PlanDeCuentaRepository;
use Illuminate\Support\Facades\DB;

class BancoPlanDeCuentaService
{

    public function createDefaultCorporativo(Bancos $banco)
    {
        $banco_plan_actual = $banco->bancoplandecuenta;

        $user = $banco->usuario;

        $country_db = config('countries.name_reverse')[$user->Pais];

        if(!$banco_plan_actual)
        {
            $configuracion_plan = $user->configuracionplandecuentas;
            $plan_padre = PlanDeCuenta::on($country_db)->where('IDPlanDeCuenta', $configuracion_plan->IDCtaBancos)->first();

            if($plan_padre)
            {
                $max_codigo = DB::connection($country_db)->select('EXEC ObtenerMaxCodigoPCxIDPadre ' . $user->IDUsuario . ', ' . $plan_padre->IDPlanDeCuenta);
                
                $nombre_cuenta = "Cta cte banco " . $banco->bancobase->Nombre;
                if($max_codigo[0]->Puntos)
                {
                    $codigo = $plan_padre->Codigo . '.' . $max_codigo[0]->Numero + 1;
                } else {
                    $codigo = $max_codigo[0]->Numero + 1;
                }
            
                $plan_cuenta_repository = new PlanDeCuentaRepository($user->IDUsuario, $country_db);

                $plan_cuenta = $plan_cuenta_repository->create([
                    'Codigo' => $codigo,
                    'Nombre' => $nombre_cuenta,
                    'IDUsuario' => $user->IDUsuario,
                    'AdminiteAsientoManual' => 0,
                    'TipoDeCuenta' => 'ACTIVO'
                ]);

                $banco_plan_cuenta = new BancoPlanDeCuentaRepository($user->IDUsuario, $country_db);
                $banco_plan_cuenta->create($banco->IDBanco, $plan_cuenta->IDPlanDeCuenta);
            }
        }
    }
}
