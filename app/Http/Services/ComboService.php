<?php
namespace App\Http\Services;

use App\Models\Concept;
use App\Models\ComboConcept;
use App\Traits\ConceptTrait;
use App\Models\PriceHistorical;
use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use App\Providers\Addons\Facades\Transactions;
use App\Repositories\Mssql\ConceptsRepository;
use App\Repositories\Mssql\ConceptsStockRepository;

Class ComboService extends Service{
    
    use ConceptTrait;
    
    public function __construct(
        public ConceptService $conceptService,
        public ConceptStockService $conceptStock,
        public ConceptsRepository $repository,
        public ConceptsStockRepository $conceptsStockRepository,
        ){    
    }

    public function store($payload){
            
        $comboItems = null;
        $stock = $payload['stock'] ?? null;
        $payload = [...$payload, ...["Tipo" => "C"]];

        $errors = [];

        if(Concept::duplicateSku($payload['Codigo'])->first()) throw new ContabiliumException('SKU_DUPLICATED');
        if(JWTAuth::user()->UsaPlanCorporativo){
            if($payload['IDPlanDeCuentaCompras'] ?? null) ;
            if($payload['IDPlanDeCuentaVentas'] ?? null);
            if($payload['IDPlanDeCuentaMercaderia'] ?? null);
        }

        $this->setComboValues($payload["comboItems"], $comboItems);
        $combo = Concept::whereIn('IDConcepto',collect($comboItems)->pluck('IDConceptoItem')->toArray())->get();
        if($combo->filter(fn($item) => $item->Tipo === "C")->count() > 0) throw new ContabiliumException('COMBO_IN_COMBO');
        if($combo->map(fn($item) => $item->IDMoneda)->unique()->count() > 1) throw new ContabiliumException('DIFF_CURRENCY_COMBO');
        
        $this->transactionOn();
        
        $this->conceptService->sanitize($payload);
        
        unset($payload["comboItems"]);
        unset($payload['stock']);

        $concept = Transactions::createSql(new Concept, $payload);    
        
        $concept->combo()->createMany($comboItems);

        $this->conceptService->store($concept);

        if($stock)
            $this->conceptStock->createStockConcepts($concept, $stock);
        
        $this->commit();

        return ["id" => $concept->IDConcepto];
        
    }

    public function index($queryParams){
        $query = $this->repository->getCombos($queryParams);

        if($queryParams['paginate'] ?? null &&  filter_var($queryParams['paginate'], FILTER_VALIDATE_BOOLEAN))
            return $query->paginate($queryParams['limit']??15);

        return $query->get();
    }

    public function update($payload, $id){
        $comboItems = null;
        $payload = [...$payload, ...["Tipo" => "C"]];

        if(!$conceptDb = $this->repository->getConceptWithRelations($id)) throw new ContabiliumException('ENTITY_NOT_FOUND');
        if($this->repository->duplicateCode($payload['Codigo'], $id)) throw new ContabiliumException('SKU_DUPLICATED');

        $reservoir = $this->conceptsStockRepository->getStockByConcept($id)->get('Reserva')->sum('Reserva');
        $this->setComboValues($payload["comboItems"], $comboItems);
           
        $comboDb = $conceptDb->combo->map(fn($item) => [$item->IDConceptoItem, $item->Cantidad]); 
        $comboDiff = $this->diffCombo($comboItems, $comboDb->toArray());
           
        if($reservoir > 0 && $comboDiff) throw new ContabiliumException('CURRENT_RESERVATIONS_COMBO');
        if(collect($comboItems)->first(fn($item) => $item["IDConceptoItem"] == $id) > 0) throw new ContabiliumException('PARENT_CONCEPT_ITEM');
        if($conceptDb->Tipo == "P" && ComboConcept::where('IDConceptoItem', $id)->first()) throw new ContabiliumException('PRODUCT_ON_COMBO');
        if($conceptDb->combo()->get()->filter(fn($item) => $item->item()->first()?->Tipo === "C")->count() > 0) throw new ContabiliumException('COMBO_IN_COMBO');
        if($conceptDb->combo()->get()->map(fn($item) => $item->item()->first()?->IDMoneda)->unique()->count() > 1) throw new ContabiliumException('DIFF_CURRENCY_COMBO');
    
        
        if($payload["comboItems"] ?? null ) unset($payload["comboItems"]);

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