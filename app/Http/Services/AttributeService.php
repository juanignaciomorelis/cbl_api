<?php

namespace App\Http\Services;

use App\Repositories\Mssql\AttributesRepository;
use App\Repositories\Mssql\ItemsAttributesRepository;

class AttributeService extends Service
{
    public function __construct(
        public AttributesRepository $repository,
        public ItemsAttributesRepository $itemsRepository,
        ){}

    function save($payload){
        $status = 400;
        $body   = 'Undefined error';
        
        $items = $payload['items'];
        $attribute = [
            'Nombre' => $payload['Nombre'],
            'Descripcion' => $payload['Descripcion'],
        ];
        
        $saveAttribute = $this->repository->saveAttribute($attribute);
        $body = $saveAttribute;
        
        if ($saveAttribute['IDAtributo']){
            $errors = [];
            foreach ($items as $item) {
                if ($this->itemsRepository->duplicateName($item['name'])) $errors[] = $item['name'].' already exists';
            }            
        }

        return response()->json($body,$status);
    }

}