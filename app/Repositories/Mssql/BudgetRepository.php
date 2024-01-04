<?php

namespace App\Repositories\Mssql;

use App\Models\Budget;
use App\Models\BudgetDetail;
use App\Models\Concept;
use App\Providers\Addons\Facades\JWTAuth;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use PHPUnit\Util\Exception;

class BudgetRepository
{
    public function getBudgets($queryParams)
    {
        $query = Budget::with([
            'user',
            'seller',
            'currency',
            'currency.currencybase',
            'saleCondition',
            'person'
        ]);
        $query->where('Presupuestos.IDUsuario', JWTAuth::id());
        if ($queryParams['status'] ?? null) {
            $query->where('Presupuestos.Estado', $queryParams['status']);
        }
        if ($queryParams['fromDate'] ?? null) {
            $query->where('Presupuestos.FechaAlta','>=', $queryParams['fromDate']);
        }
        if ($queryParams['toDate'] ?? null) {
            $query->where('Presupuestos.FechaAlta','<=', $queryParams['toDate']);
        }

        if (($queryParams['condition'] ?? null)) {
            $condition = str_replace('-', '', $queryParams['condition']);
            $query->where(fn($q) =>
            $q->Where('Presupuestos.Numero', (integer)$condition)
                ->orWhereHas('person', fn($q) =>
                $q->where('RazonSocial','like', "%{$queryParams['condition']}%")
                    ->orWhere('NroDocumento', $condition)
                    ->orWhere('NombreFantansia','like',"%{$queryParams['condition']}%")));

        }
        $query->orderBy('Presupuestos.Numero', 'DESC');
        $query->configQuery($queryParams);

        return $query;
    }

    public function getBudget($id){
        return Budget::with([
            'user',
            'seller',
            'currency',
            'currency.currencybase',
            'saleCondition',
            'person',
            'person.city',
            'person.province',
            'person.country',
            'budgetDetails',
            'budgetDetails.concept',
            'budgetDetails.currency',
            'budgetDetails.currency.currencybase'
        ])->find($id);
    }

    public function delete($id){
        $budget = Budget::find($id);
        $budget->delete();
    }

    /**
     * @param $q
     * @return array|false
     */
    public function store($q){
        try{
            DB::beginTransaction();
            $budget = Budget::create([
                "IDPersona" => $q["IDPersona"],
                "Numero" => $q["Numero"],
                "Nombre" => $q["Nombre"],
                "Descripcion" => $q["Descripcion"],
                "FechaAlta" => Carbon::createFromFormat('d/m/Y', $q["FechaAlta"]),
                "FechaValidez" => Carbon::createFromFormat('d/m/Y', $q["FechaValidez"]),
                "FormaDePago" => "",
                "Estado" => $q["Estado"],
                "Observaciones" => $q["Observaciones"],
                "ImporteTotalNeto" => 0,
                "ImporteTotalBruto" => 0,
                "UsuarioAlta" => JWTAuth::user()->Email,
                "UsuarioModifica" => $q["UsuarioModifica"],
                "Tipo" => $q["Tipo"],
                "IDCondicionVenta" => $q["IDCondicionVenta"],
                "IDMoneda" => $q["IDMoneda"],
                "TipoDeCambio" => $q["TipoDeCambio"],
                "IdVendedor" => $q["IdVendedor"],
                "IDUsuario" => JWTAuth::id(),
            ]);
            $totalNetAmount = 0;
            $grossTotalAmount = 0;
            foreach ($q['items'] as $item){
                $concept = Concept::find($item['IDConcepto']);
                $netoGravado = $item['Cantidad']*($item['PrecioUnitario'] - ($item['PrecioUnitario']*$item['Bonificacion']/100));
                $totalNetAmount += $netoGravado + ($netoGravado * $item['Iva']/100);
                $grossTotalAmount += $netoGravado;
                BudgetDetail::create([
                    "IDPresupuesto"=> $budget->IDPresupuesto,
                    "Cantidad" => $item['Cantidad'],
                    "Concepto" => $item['Concepto'],
                    "PrecioUnitario" => $item['PrecioUnitario'],
                    "Iva" => $item['Iva'],
                    "Bonificacion" => $item['Bonificacion'],
                    "IDConcepto" => $item['IDConcepto'],
                    "IDMoneda" => $concept->IDMoneda,
                ]);
            }
            $budget->update([
                "ImporteTotalNeto" => round($totalNetAmount,2),
                "ImporteTotalBruto" => round($grossTotalAmount,2)
            ]);

            DB::commit();
            return ["id" => $budget->IDPresupuesto];
        }catch (Exeption $ex){
            DB::rollBack();
            //Log::info('storeEntity_code_error', $ex); //Guarda informacion en el LOG
            return false;
        }
    }
}