<?php

namespace App\Repositories\Mssql;

use App\Models\Budget;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Support\Facades\Log;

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
            $query->where('Presupuestos.FechaAlta','<=', $queryParams['fromDate']);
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

    public function store($q){
        try{

            return Budget::create([
                "IDPersona" => $q["IDPersona"],
                "Numero" => $q["Numero"],
                "Nombre" => $q["Nombre"],
                "Descripcion" => $q["Descripcion"],
                "FechaAlta" => $q["FechaAlta"],
                "FechaValidez" => $q["FechaValidez"],
                "FormaDePago" => $q["FormaDePago"],
                "Estado" => $q["Estado"],
                "Observaciones" => $q["Observaciones"],
                "ImporteTotalNeto" => $q["ImporteTotalNeto"],
                "ImporteTotalBruto" => $q["ImporteTotalBruto"],
                "UsuarioAlta" => $q["UsuarioAlta"],
                "UsuarioModifica" => $q["UsuarioModifica"],
                "Tipo" => $q["Tipo"],
                "IDCondicionVenta" => $q["IDCondicionVenta"],
                "IDMoneda" => $q["IDMoneda"],
                "TipoDeCambio" => $q["TipoDeCambio"],
                "IdVendedor" => $q["IdVendedor"],
                "IDUsuario" => JWTAuth::id(),
            ]);
        }catch (Exeption $ex){
            //Log::info('storeEntity_code_error', $ex); //Guarda informacion en el LOG
            return $ex;
        }
    }
}