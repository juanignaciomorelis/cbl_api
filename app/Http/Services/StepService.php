<?php

namespace App\Http\Services;
use App\Http\Services\VariantService;
use App\Repositories\Mssql\ItemsAttributesRepository;

class StepService extends Service
{
    public function __construct(public VariantService $variantService, public ItemsAttributesRepository $itemsRepository){}

    public function validateStep($payload){

        //Validation
        if (in_array($payload->step, [1,4])) $this->variantService->conceptsValidations($payload);
        if($payload->step == 2) $this->variantService->attributes($payload->Atributo, null);
        $this->checkErrors($this->variantService->errors);
        
        //Create schema of child concepts
        if ($payload->step == 2) {
            $this->itemsRepository->getItemsAttribute($idAttribute);
            dd();
        }

        return $this->variantService->errors;

    }
}