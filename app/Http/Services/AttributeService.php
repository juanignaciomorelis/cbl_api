<?php

namespace App\Http\Services;

use App\Models\Attributes;
use App\Repositories\Mssql\AttributesRepository;
use App\Repositories\Mssql\ConceptsAttributesRepository;
use App\Repositories\Mssql\ItemsAttributesRepository;

class AttributeService extends Service
{
    public function __construct(
        public AttributesRepository $repository,
        public ItemsAttributesRepository $itemsRepository,
        public ConceptsAttributesRepository $conceptsAttributesRepository,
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

    public function delete(int $idAttribute){
        $attribute = $this->repository->getById($idAttribute);
        if (!$attribute) return response()->json(['code' => 'Attribute does not exist'],400);

        $conceptAttribute = $this->conceptsAttributesRepository->getByIdAttribute($idAttribute);
        if ($conceptAttribute->count() > 0) return response()->json(['code' => 'Attribute in use'],400);

        $this->itemsRepository->deleteByAttribute($idAttribute);
        $attribute->delete();
        return response(null, 204);
    }
}