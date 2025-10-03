<?php

namespace App\Http\Services;

use App\Models\Budget;
use App\Models\Concept;
use App\Models\SaleCondition;
use App\Models\UsuariosAdicionales;
use App\Models\Rate;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\BudgetRepository;
use App\Exceptions\ContabiliumException;
use App\Repositories\Mssql\CurrencyRepository;
use App\Repositories\Mssql\PersonaRepository;
use App\Exports\BudgetExport;
use App\Exports\BudgetDetailedExport;
use Maatwebsite\Excel\Facades\Excel;
use App\Http\Services\ElasticMailService;
use App\Http\Services\CalculateService;
use App\Http\Services\ExportPdfService;

class BudgetService extends Service
{
    public function __construct(
            public BudgetRepository   $budgetRepository,
            public PersonaRepository  $personaRepository,
            public CurrencyRepository $currencyRepository,
            public ElasticMailService $elasticMailService,
            public CalculateService $calculateService,
            public ExportPdfService $exportPdfService
            )
    {
    }

    public function getBudgets(array $queryParams = [])
    {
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

    public function store(array $payload = [])
    {
        if($this->validate($payload) && $this->validateItem($payload['items'])) {
            $payload['Numero'] = $this->getNextNumber();
            return $this->budgetRepository->store($payload);
        }else {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
     }

    public function update(array $payload = [] , $id)
    {
        if($this->validate($payload) && $this->validateItem($payload['items'])) {
            return $this->budgetRepository->update($payload, $id);
        }else {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

    public function excelExport(array $queryParams = [])
    {
        $query = $this->budgetRepository->getBudgets($queryParams)->get();

        if(isset($queryParams['type']) && $queryParams['type'] == 'detailed')
            return Excel::download(new BudgetDetailedExport($query, $this->calculateService->getUserDecimals()), 'budgetsDetailed.xlsx', \Maatwebsite\Excel\Excel::XLSX);

        return Excel::download(new BudgetExport($query), 'budgets.xlsx', \Maatwebsite\Excel\Excel::XLSX);
    }

    public function sendMail($payload)
    {
        //TODO: Validar que exista el BUDGETID para el USUARIO
        if(!isset($payload['id']) || !$payload['id']) throw new ContabiliumException('BUDGET_ID_REQUIRED_ERROR');

        $budget = $this->budgetRepository->getBudget($payload['id']);

        if(!$budget) throw new ContabiliumException('BUDGET_NOT_FOUND');

        //El archivo se nombra según el pais
        $payload['entity'] = (JWTAuth::country() == 'cl') ? 'Cotización' : 'Presupuesto';
        $payload['filetype'] = 'application/pdf';
        $payload['file'] = $this->exportPdfService->preview($payload['id'], $payload['entity']);
        $payload['fileName'] = $this->exportPdfService->fileName($payload['id']);
        $payload['logo'] = JWTAuth::user()->Logo;

        return $this->elasticMailService->sendMail($payload, JWTAuth::id(), JWTAuth::country());
    }

    public function lastNumber(){
        return ['number' => $this->getNextNumber(true)];
    }

    private function validate($budget)
    {
        //Valida si existe el cliente seleccionado
        if (!$this->personaRepository->getById($budget['IDPersona'])->first()) {
            throw new ContabiliumException('CUSTOMER_SELECTED_NOT_FOUND');
        }

        //Valida si existe el moneda seleccionado
        if (!$this->currencyRepository->getCurrency($budget['IDMoneda'])) {
            throw new ContabiliumException('CURRENCY_SELECTED_NOT_FOUND');
        }

        //Valida si existe el vendedor de venta seleccionado
        if (!empty($budget['IdVendedor']) && !UsuariosAdicionales::on(JWTAuth::country())
            ->where('IDUsuarioAdicional', $budget['IdVendedor'])
            ->where(function ($query) {
                $query->where('IDUsuario', JWTAuth::id())
                    ->orWhere('IDUsuario', JWTAuth::parentId() ?? 0);
            })->first()) {
            throw new ContabiliumException('SELLER_SELECTED_NOT_FOUND');
        }

        //Valida si existe la condicion de venta seleccionado
        if (!SaleCondition::where(['IDCondicionVenta' => $budget['IDCondicionVenta'], 'IDUsuario' => JWTAuth::id()])->first()) {
            throw new ContabiliumException('SALE_CONDITION_SELECTED_NOT_FOUND');
        }

        return true;
    }

    private function validateItem($items)
    {
        foreach ($items as $item) {
            if (is_null($item['IDConcepto'])) {
                continue;
            }
            $concept = Concept::where(['IDConcepto' => $item['IDConcepto'], 'IDUsuario' => JWTAuth::id()])->first();

            if (!$concept) {
                throw new ContabiliumException('CONCEPT_SELECTED_NOT_FOUND');
            } elseif ($concept['Estado'] != 'A') {
                throw new ContabiliumException('CONCEPT_SELECTED_IS_INACTIVE');
            }
            if($item['IDTasaIva'] && !Rate::where('IDTasaIva', $item['IDTasaIva'])->first()) throw new ContabiliumException('CONCEPT_RATE_ERROR');
        }
        return true;
    }

    private function getNextNumber($cast = false)
    {
        $lastBudget = Budget::where(['IDUsuario' => JWTAuth::id()])->orderBy('Numero', 'desc')->limit(1)->first();
        
        $nextNumber = $lastBudget ? $lastBudget->Numero + 1 : 1;
        
        if($cast) {
            return str_pad($nextNumber, 8, '0', STR_PAD_LEFT);
        }
        
        return $nextNumber;
    }
}