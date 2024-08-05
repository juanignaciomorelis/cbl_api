<?php

namespace App\Http\Services;

use App\Models\Budget;
use App\Models\Concept;
use App\Models\SaleCondition;
use App\Models\UsuariosAdicionales;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\BudgetRepository;
use App\Exceptions\ContabiliumException;
use App\Repositories\Mssql\CurrencyRepository;
use App\Repositories\Mssql\PersonaRepository;
use App\Exports\BudgetExport;
use App\Exports\BudgetDetailedExport;
use Maatwebsite\Excel\Facades\Excel;

class BudgetService extends Service
{

    public function __construct(
            public BudgetRepository   $budgetRepository,
            public PersonaRepository  $personaRepository,
            public CurrencyRepository $currencyRepository
    )
    {
    }

     public function getBudgets(array $queryParams = []){
         $this->defaultLimit($queryParams['limit'] ?? null);

         $query = $this->budgetRepository->getBudgets($queryParams);
         if ($queryParams['paginate'] ?? null){
             return $query->paginate($this->limit);
         }

         return $query->limit($this->limit)->get();
     }

    public function getBudget($id)
    {
        $budget = $this->budgetRepository->getBudget($id);
        if (!$budget) throw new ContabiliumException('BUDGET_NOT_FOUND');
        return $budget;
    }

    public function delete($id)
    {
        $budget = $this->budgetRepository->getBudget($id);
        if (!$budget) throw new ContabiliumException('BUDGET_NOT_FOUND');
        return $this->budgetRepository->delete($id);
    }

    public function store(array $payload = []){
        if($this->validate($payload) && $this->validateItem($payload['items'])){
            $payload['Numero'] = $this->getNextNumber();
            return $this->budgetRepository->store($payload);
        }else{
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
     }

    public function update(array $payload = [] , $id){
        if($this->validate($payload) && $this->validateItem($payload['items'])){
            return $this->budgetRepository->update($payload, $id);
        }else{
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }
    
    public function excelExport(array $queryParams = []){
        $query = $this->budgetRepository->getBudgets($queryParams)->get();

        if(isset($queryParams['type']) && $queryParams['type'] == 'detailed') {
            $budgetDetailed = $this->exportDetailed($query);
            return Excel::download(new BudgetDetailedExport($budgetDetailed), 'budgetsDetailed.xlsx', \Maatwebsite\Excel\Excel::XLSX);
        }

        return Excel::download(new BudgetExport($query), 'budgets.xlsx', \Maatwebsite\Excel\Excel::XLSX);
    }

    private function validate($budget){
        //Valida si existe el cliente seleccionado
        if (!$this->personaRepository->getById($budget['IDPersona'])->first()) {
            throw new ContabiliumException('CUSTOMER_SELECTED_NOT_FOUND');
        }

        //Valida si existe el moneda seleccionado
        if (!$this->currencyRepository->getCurrency($budget['IDMoneda'])) {
            throw new ContabiliumException('CURRENCY_SELECTED_NOT_FOUND');
        }

        //Valida si existe el vendedor de venta seleccionado
        if (!empty($budget['IdVendedor']) && !UsuariosAdicionales::where(['IDUsuarioAdicional' => $budget['IdVendedor'], 'IDUsuario' => JWTAuth::id()])->first()) {
            throw new ContabiliumException('SELLER_SELECTED_NOT_FOUND');
        }

        //Valida si existe la condicion de venta seleccionado
        if (!SaleCondition::where(['IDCondicionVenta' => $budget['IDCondicionVenta'], 'IDUsuario' => JWTAuth::id()])->first()) {
            throw new ContabiliumException('SALE_CONDITION_SELECTED_NOT_FOUND');
        }

        return true;
    }

     private function validateItem($items){
        foreach ($items as $item){
            $concept = Concept::where(['IDConcepto' => $item['IDConcepto'], 'IDUsuario' => JWTAuth::id()])->first();
            if (!$concept) {
                throw new ContabiliumException('CONCEPT_SELECTED_NOT_FOUND');
            }elseif ($concept['Estado'] != 'A') {
                throw new ContabiliumException(['CONCEPT_SELECTED_IS_INACTIVE']);
            }
        }
        return true;
     }

    private function getNextNumber()
    {
        $lastBudget = Budget::where(['IDUsuario' => JWTAuth::id()])
            ->orderBy('Numero', 'desc')->limit(1)->first();
        return $lastBudget ? $lastBudget->Numero + 1 : 1;
    }
    
    private function exportDetailed($query)
    {
        $budgets = [];
        
        foreach($query as $budget){

            foreach($budget->budgetDetails as $item){
                $budgetItem['numero'] = $budget->Numero;
                $budgetItem['razon'] = $budget->Numero;
                $budgetItem['fecha'] =  $budget->FechaAlta->format('d/m/Y');
                $budgetItem['estado'] =  config('budget.' . $budget->Estado);
                $budgetItem['nombre'] =  $budget->Nombre;
                $budgetItem['validez'] =  $budget->FechaValidez->format('d/m/Y');
                $budgetItem['pago'] =  $budget->FormaDePago;
                $budgetItem['observaciones'] =  $budget->Observaciones;
                $budgetItem['moneda'] =  $budget->currency->currencybase->CodigoMoneda;
                $budgetItem['total'] =  $budget->ImporteTotalNeto;
                $budgetItem['alta'] =  $budget->UsuarioAlta;
                $budgetItem['modifica'] =  $budget->UsuarioModifica;
                $budgetItem['vendedor'] =  $budget->seller->Email ?? null;
                
                $budgetItem['codigo'] = $item->concept->Codigo ?? null;
                $budgetItem['producto'] = $item->Concepto;
                $budgetItem['cantidad'] = $item->Cantidad;
                $budgetItem['PrecioUnitario'] = $item->PrecioUnitario;
                $budgetItem['bonificacion'] = $item->Bonificacion;
                $budgetItem['iva'] = $item->Iva;
                
                $budgets[] = $budgetItem;
                
            }

        }

        return $budgets;
    }
}