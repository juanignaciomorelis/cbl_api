<?php

namespace App\Http\Services;

use App\Exceptions\ContabiliumException;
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
    ) {
    }

    public function save($payload)
    {
        $response = response()->json(['code' => 'This name already exist'], 400);

        $items = $payload['items'];
        unset($payload['items']);

        if (!$this->repository->getByName($payload['Nombre'])) {
            $saveAttribute = $this->repository->saveAttribute($payload);
        }

        if (isset($saveAttribute)) {
            $this->saveItemAttribute($items, $saveAttribute);
            $response = response(null, 200);
        }

        return $response;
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
        if (!$attribute) return response()->json(['code' => 'Attribute does not exist'], 400);

        $conceptAttribute = $this->conceptsAttributesRepository->getByIdAttribute($idAttribute);
        if ($conceptAttribute->count() > 0) return response()->json(['code' => 'Attribute in use'], 400);

        $this->itemsRepository->deleteByAttribute($idAttribute);
        $attribute->delete();
        return response(null, 204);
    }

    public function updateAttribute($payload, $idAttribute)
    {
        $response           = response()->json(['code' => 'This name is already in use'], 400);
        $getAttributeName   = $this->repository->getByName($payload['Nombre']);
        $repeatedName       = false;
        if ($getAttributeName) {
            $repeatedName = $getAttributeName->where([['IDAtributo', '!=', $idAttribute], ['Nombre', $payload['Nombre']]])->first();
        }

        $items = $payload['items'];
        unset($payload['items']);


        if (!$repeatedName) {
            $updateAttribute    = $this->repository->updateAttribute($payload, $idAttribute);
            if (isset($updateAttribute['code'])) return response()->json($updateAttribute, 400);
        }

        if (isset($updateAttribute)) {
            $this->updateItemAttribute($items, $idAttribute);
            $response = response(null, 200);
        }

        return $response;
    }

    public function updateItemAttribute(array $items, int $idAttribute)
    {
        $itemsDB        = $this->itemsRepository->getItemsAttribute($idAttribute);
        $itemsNameDB    = $itemsDB->pluck('Nombre')->toArray();

        $payloadItem = [];
        foreach ($items as $item) {
            $itemAttribute = [
                'Nombre' => $item['name'],
                'Descripcion' => isset($item['description']) ? $item['description'] : null,
            ];
            if (!in_array($itemAttribute['Nombre'], $itemsNameDB)) $payloadItem[] = $itemAttribute['Nombre'];

            $exist =  $itemsDB->filter(function ($item) use ($itemAttribute) {
                return $item->Nombre == $itemAttribute['Nombre'];
            })->first();

            if ($exist) {
                if ($exist->Trashed()) $exist->restore();
                $this->itemsRepository->updateItemAttribute($exist, $itemAttribute);
            }
            if (!$exist) {
                $this->itemsRepository->saveItemAttribute($itemAttribute, $idAttribute);
            }
        }

        $this->itemsRepository->deleteByName($payloadItem);
    }


    public function restoreAttribute(array $attribute)
    {
        $deleted = $this->repository->isDeleted($attribute);
        if ($deleted) return response(null, 200);
        return response()->json(['code' => 'Attribute name not found'], 400);
    }


    public function activateAttribute($idAttribute)
    {
        $response   = response()->json(['code' => 'Attribute not found'], 400);
        $attribute  = $this->repository->getById($idAttribute);

        if ($attribute) {
            $active     = $attribute->Activo;
            $activate   = $active ? false : true;

            $activeAttribute    = $this->repository->activateAttribute($idAttribute, $activate);
            $activeItem         = $this->itemsRepository->activateItem($idAttribute, $activate);

            $response = response(null, 200);
        }

        return $response;
    }


    public function getById($attribute)
    {
        return $this->repository->getByIdWhitItems($attribute) ?? throw new ContabiliumException('ENTITY_NOT_FOUND');
    }
}
