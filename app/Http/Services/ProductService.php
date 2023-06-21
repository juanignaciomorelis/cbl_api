<?php

namespace App\Http\Services;

use App\Models\Concept;
use App\Models\Product;
use App\Models\ComboConcept;
use App\Traits\ConceptTrait;
use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\ProductRepository;
use App\Providers\Addons\Facades\Transactions;
use App\Repositories\Mssql\ConceptsRepository;
use App\Repositories\Mssql\ConceptsStockRepository;

class ProductService extends Service
{

    private $userId;
    private $dbCountry;

    public function __construct(
        public ConceptService $conceptService,
        public ConceptStockService $conceptStock,
        public ConceptsRepository $repository,
        public ConceptsStockRepository $conceptsStockRepository,
        $userId = null, $dbCountry = null,
        ) {
        $this->userId = $userId;
        $this->dbCountry = $dbCountry;
    }

    public function getProductsIdsByCurrency(int $currencyId): \Illuminate\Database\Eloquent\Collection
    {   
        $productRepository = new ProductRepository($this->userId, $this->dbCountry);
        return $productRepository->getProductsIdsByCurrency($currencyId);
    }

    use ConceptTrait;
    
    public function store($payload){
            
        $stock = $payload['stock'] ?? null;
        $payload = [...$payload, ...["Tipo" => "P"]];
        $errors = [];

        if(Concept::duplicateSku($payload['Codigo'])->first()) throw new ContabiliumException('SKU_DUPLICATED');
        if(JWTAuth::user()->UsaPlanCorporativo){
            if($payload['IDPlanDeCuentaCompras'] ?? null) ;
            if($payload['IDPlanDeCuentaVentas'] ?? null);
            if($payload['IDPlanDeCuentaMercaderia'] ?? null);
        }
        
        $this->transactionOn();
        
        $this->conceptService->sanitize($payload);
        
        unset($payload['stock']);

        $concept = Transactions::createSql(new Concept, $payload);    
        
        $this->conceptService->store($concept);

        if($stock)
            $this->conceptStock->createStockConcepts($concept, $stock);
        
        $this->commit();

        return ["id" => $concept->IDConcepto];
        
    }

    public function index($queryParams){
        $query = $this->repository->getProducts($queryParams);

        if($queryParams['paginate'] ?? null &&  filter_var($queryParams['paginate'], FILTER_VALIDATE_BOOLEAN))
            return $query->paginate($queryParams['limit']??15);

        return $query->get();
    }

    public function update($payload, $id){
        $comboItems = null;
        $payload = [...$payload, ...["Tipo" => "P"]];
        
        if(!$conceptDb = $this->repository->getConceptWithRelations($id)) throw new ContabiliumException('ENTITY_NOT_FOUND');
        if($this->repository->duplicateCode($payload['Codigo'], $id)) throw new ContabiliumException('SKU_DUPLICATED');    
    
        $this->conceptService->sanitize($payload);
        
        $conceptDb->combo()->upsert(collect($comboItems)->map(fn($item) => array_merge($item, ["IDConceptoCombo" => $id]))->toArray(), ["IDConceptoItem", "IDConceptoCombo"]);
        ComboConcept::where("IDConceptoCombo", $id)->whereNotIn("IDConceptoItem", collect($comboItems)->pluck('IDConceptoItem'))->delete();
        
        $this->conceptService->update($conceptDb, $payload, $id);

        $this->commit();
        return ["id" => $conceptDb->IDConcepto];
    }

    protected function setComboValues($combo, &$items){
        foreach($combo as $comboItem){
            $items[] = ["IDConceptoItem" => $comboItem["item"], "Cantidad" => $comboItem["quantity"]];
        }
    }
}
