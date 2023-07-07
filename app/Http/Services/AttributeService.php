<?php

namespace App\Http\Services;

use App\Models\Attributes;
use App\Repositories\Mssql\AttributesRepository;
use App\Repositories\Mssql\ItemsAttributesRepository;

class AttributeService extends Service
{
    public function __construct(
        public AttributesRepository $repository,
        public ItemsAttributesRepository $itemsRepository,
        ){}

    public function save($payload){ 
        $response = response()->json(['code' => 'This name already exist'],400);
        
        $items = $payload['items'];
        unset($payload['items']);
        
        if (!$this->repository->getByName($payload['Nombre'])) {
            $saveAttribute = $this->repository->saveAttribute($payload);
        }
        
        if (isset($saveAttribute)){
            $this->saveItemAttribute($items, $saveAttribute);
            $response = response(null,200);       
        }

        return $response;
    }

    public function saveItemAttribute(array $items, int $idAttribute){       
        foreach ($items as $item){
            $itemAttribute = [
                'Nombre' => $item['name'],
                'Descripcion' => isset($item['description']) ? $item['description'] : null,
            ];

            $this->itemsRepository->saveItemAttribute($itemAttribute, $idAttribute);
        }       
    }

    public function get($queryParams){
        $query = $this->repository->getAttribute($queryParams);

        if($queryParams['paginate'] ?? null &&  filter_var($queryParams['paginate'], FILTER_VALIDATE_BOOLEAN))
            return $query->paginate($queryParams['limit']??15);
        
        return $query->get();
        
    }
}