<?php

namespace App\Http\Services;

use App\Exceptions\ContabiliumException;
use App\Models\ItemsAttribute;
use App\Repositories\Mssql\AttributesRepository;
use App\Repositories\Mssql\ConceptsAttributesRepository;
use App\Repositories\Mssql\ItemsAttributesRepository;

class ItemsAttributeService extends Service
{
    public function __construct(
        public ItemsAttributesRepository $repository,
        public AttributesRepository $attributeRepository,
        public ConceptsAttributesRepository $conceptsAttributesRepository,
    ) {
    }

    public function sanatize($items, $idAttribute)
    {
        $itemsDB = $this->repository->getItemsAttribute($idAttribute);
        $itemsIdDB = $itemsDB->pluck('IDItemsAtributos')->toArray();
        $deleteItems = array_diff($itemsIdDB, array_column($items, 'id'));

        if ($this->conceptsAttributesRepository->getsByIdsItemAttribute($deleteItems))
            throw new ContabiliumException('ATTRIBUTE_IN_USE');


        foreach ($items as $item) {
            $existingItem = ItemsAttribute::getByName($item['name'], $idAttribute);
            
            if (isset($item['id'])) {
                $inUse = ($this->conceptsAttributesRepository->getByIdItemAttribute($item['id'])?->count() > 0);

                $modified = false;
                if ($inUse) {
                    $itemDB = $this->repository->getById($item['id']);

                    $modified = (
                        $itemDB->Nombre != $item['name'] || 
                        (isset($item['description']) && $item['description'] != $itemDB->Descripcion)
                    );
                }
                
                if ($modified) throw new ContabiliumException('ATTRIBUTE_IN_USE');
            }

            if ((isset($item['id']) && $existingItem->firstWhere('IDItemsAtributos', '!=', $item['id'])) || (empty($item['id']) && $existingItem->first()))
                throw new ContabiliumException('ATTRIBUTE_EXISTS');
        }

        return ['save' => $items, 'delete' => $deleteItems];
    }
}
