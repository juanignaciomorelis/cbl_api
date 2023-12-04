<?php

namespace App\Repositories\Mssql;

use Exception;
use App\Models\ItemsAttribute;
use App\Exceptions\ContabiliumException;

class ItemsAttributesRepository
{
    public function saveItemAttribute(array $item, int $idAttribute){
        if (!$deleted = $this->isDeleted($item, $idAttribute)) {
            try {
                return ItemsAttribute::create([...$item, 'IDAtributo' => $idAttribute]);
            }catch(Exception $e){
                throw new ContabiliumException("SQL_FAILED", $e->getMessage());
            } 
        }
        
        $deleted->update([...$item]);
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

    public function updateItemAttribute($id ,$idAttribute, array $payload){
        $item = ItemsAttribute::where([['IDAtributo', $idAttribute],['IDItemsAtributos',$id]])->first();
    
        if ($deleted = $this->getDeletedByName($payload['Nombre'])) $deleted->update([
            'Nombre' => $item->Nombre,
            'Descripcion' => $item->Descripcion,
        ]);

        try {
            return $item->update([...$payload]);
        } catch (Exception $e) {
            throw new ContabiliumException("SQL_FAILED", $e->getMessage());
        }
    }

    public function getById(int $IDItemsAtributos){
        return ItemsAttribute::find($IDItemsAtributos);
    }
    
    public function getByName(string $name, int $idAttribute){
        return ItemsAttribute::getByName($name, $idAttribute)->first();        
    }

    public function getItemsAttribute(int $idAttribute){
        return ItemsAttribute::where('IDAtributo', $idAttribute)->get();
    }

    public function getItemsWhitTrashed(int $idAttribute){
        return ItemsAttribute::withTrashed()->where('IDAtributo', $idAttribute)->get();
    }

    public function deleteById(array $id){
        return ItemsAttribute::whereIn('IDItemsAtributos', $id)->delete();
    }

    public function activateItem($idAttribute, $activate){
        return ItemsAttribute::where('IDAtributo', $idAttribute)->update(['Activo' => $activate]);
    }

    private function getDeletedByName($name){
        return ItemsAttribute::onlyTrashed()->where('Nombre', $name)->first();       
    }

}