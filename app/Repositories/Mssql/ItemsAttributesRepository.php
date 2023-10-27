<?php

namespace App\Repositories\Mssql;

use Exception;
use App\Models\ItemsAttribute;
use App\Exceptions\ContabiliumException;

class ItemsAttributesRepository
{
    public function saveItemAttribute(array $item, int $idAttribute){
        if (!$this->isDeleted($item, $idAttribute)) {
            try {
                return ItemsAttribute::create([...$item, 'IDAtributo' => $idAttribute]);
            }catch(Exception $e){
                throw new ContabiliumException("SQL_FAILED", $e->getMessage());
            } 
        }
        
        return [ 'code' => 'recovered successfully'];
    }

    public function isDeleted(array $item, int $idAttribute){
        $response = false;

        $deleted = ItemsAttribute::onlyTrashed()->where([['Nombre', $item['Nombre']],['IDAtributo', $idAttribute]])->first();
        if ($deleted) {
            $deleted->restore();
            $response = $this->getByName($item['Nombre'], $idAttribute);
        }
        return $response;
    }

    public function deleteByAttribute($idAttribute){
        return ItemsAttribute::where('IDAtributo', $idAttribute)->delete();
    }

    public function updateItemAttribute($item, array $payload){
        $item->Nombre = $payload['Nombre'];
        $item->Descripcion = $payload['Descripcion'];
        $item->save();
    }

    public function getByName(string $name, int $idAttribute){
        return ItemsAttribute::getByName($name, $idAttribute)->first()->IDItemsAtributos;        
    }


    public function getItemsAttribute(int $idAttribute){
        return ItemsAttribute::withTrashed()->where('IDAtributo', $idAttribute)->get();
    }

    public function deleteByName(array $name){
        return ItemsAttribute::whereIn('Nombre', $name);//->delete()
    }

    public function activateItem($idAttribute, $activate){
        return ItemsAttribute::where('IDAtributo', $idAttribute)->update(['Activo' => $activate]);
    }
}