<?php

namespace App\Http\Services;

use App\Exceptions\ContabiliumException;
use App\Models\Attributes;
use App\Models\ItemsAttribute;
use App\Repositories\Mssql\AttributesRepository;
use App\Repositories\Mssql\ConceptsAttributesRepository;
use App\Repositories\Mssql\ItemsAttributesRepository;
use Attribute;

class AttributeService extends Service
{
    public function __construct(
        public AttributesRepository $repository,
        public ItemsAttributesRepository $itemsRepository,
        public ConceptsAttributesRepository $conceptsAttributesRepository,
    ) {
    }

    public function save($payload)
    {
        $items = $payload['items'];
        unset($payload['items']);

        if ($this->repository->getByName($payload['Nombre'])) throw new ContabiliumException('ATTRIBUTE_EXISTS');
        
        $saveAttribute = $this->repository->saveAttribute($payload);
        $this->saveItemAttribute($items, $saveAttribute);

        return response()->json($saveAttribute, 200);
    }

    public function saveItemAttribute(array $items, int $idAttribute)
    {
        foreach ($items as $item) {
            $itemAttribute = [
                'Nombre' => $item['name'],
                'Descripcion' => isset($item['description']) ? $item['description'] : null,
            ];

            $this->itemsRepository->saveItemAttribute($itemAttribute, $idAttribute);
        }
    }

    public function get($queryParams)
    {
        $this->defaultLimit($queryParams['limit'] ?? null);
        $query = $this->repository->getAttribute($queryParams);

        if($queryParams['paginate'] ?? null &&  filter_var($queryParams['paginate'], FILTER_VALIDATE_BOOLEAN))
            return $query->paginate($this->limit);

        return $query->limit($this->limit)->get();
    }

    public function delete(int $idAttribute)
    {
        $attribute = $this->repository->getById($idAttribute);
        if (!$attribute)throw new ContabiliumException('ENTITY_NOT_FOUND');

        $conceptAttribute = $this->conceptsAttributesRepository->getByIdAttribute($idAttribute);
        if ($conceptAttribute->count() > 0) throw new ContabiliumException('ATTRIBUTE_IN_USE');

        $this->itemsRepository->deleteByAttribute($idAttribute);
        $attribute->delete();
        return response(null, 204);
    }

    public function updateAttribute($payload, $idAttribute)
    {
        if (Attributes::where([['IDAtributo', '!=', $idAttribute], ['Nombre', $payload['Nombre']]])->first())
            throw new ContabiliumException('ATTRIBUTE_EXISTS');

        $items = $payload['items'];
        unset($payload['items']);

        $this->repository->updateAttribute($payload, $idAttribute);
        $this->updateItemAttribute($items, $idAttribute);

        return response()->json(['id' => (int)$idAttribute], 200);
    }

    public function updateItemAttribute(array $items, int $idAttribute)
    {
        $itemsDB = $this->itemsRepository->getItemsAttribute($idAttribute);
        $itemsIdDB = $itemsDB->pluck('IDItemsAtributos')->toArray();
        $deleteItems = array_diff($itemsIdDB, array_column($items, 'id'));
        
        if($this->conceptsAttributesRepository->getByIdItemAttribute($deleteItems))
            throw new ContabiliumException('ATTRIBUTE_IN_USE');

        foreach ($items as $item) {
            $existingItem = ItemsAttribute::getByName($item['name'], $idAttribute);

            if ((isset($item['id']) && $existingItem->firstWhere('IDItemsAtributos', '!=', $item['id'])) || (empty($item['id']) && $existingItem->first()))
                throw new ContabiliumException('ATTRIBUTE_EXISTS');
    
        }
        
        $this->itemsRepository->deleteById($deleteItems);


        foreach($items as $item){
            $itemAttribute = [
                'Nombre' => $item['name'],
                'Descripcion' => isset($item['description']) ? $item['description'] : null,
            ];

            if (isset($item['id'])){
                $this->itemsRepository->updateItemAttribute($item['id'],$idAttribute, $itemAttribute);                
            }

            if (empty($item['id'])){
                $this->itemsRepository->saveItemAttribute($itemAttribute,$idAttribute);
            }
        }
    }


    public function restoreAttribute(array $attribute)
    {
        if(!$restore = $this->repository->isDeleted($attribute))throw new ContabiliumException('ENTITY_NOT_FOUND');
        return response()->json(['id' => (int)$restore], 200);
    }


    public function activateAttribute($idAttribute)
    {
        if (!$attribute = $this->repository->getById($idAttribute))throw new ContabiliumException('ENTITY_NOT_FOUND');

        $this->repository->activateAttribute($idAttribute, !$attribute->Activo);
        $this->itemsRepository->activateItem($idAttribute, !$attribute->Activo);

        return response()->json(['id' => (int)$idAttribute, 'active' => !$attribute->Activo], 200);
    }


    public function getById($attribute)
    {
        return $this->repository->getByIdWhitItems($attribute) ?? throw new ContabiliumException('ENTITY_NOT_FOUND');
    }
}
